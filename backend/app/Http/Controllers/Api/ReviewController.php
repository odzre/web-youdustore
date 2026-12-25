<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Review;
use Illuminate\Support\Facades\DB;


class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $orderId = $request->query('order_id');

        // 🔹 1. Jika ada order_id → popup invoice
        if ($orderId) {
            $review = Review::where('order_id', $orderId)->first();

            return response()->json([
                'status' => true,
                'exists' => (bool) $review,
                'data'   => $review ? [
                    'product_name' => $review->product_name,
                    'product'      => $review->product,
                    'comment'      => $review->comment,
                    'rating'       => $review->rating,
                    'created_at'   => $review->created_at->format('d M Y, H:i:s'),
                ] : null,
            ]);
        }

        // 🔹 2. Pagination (DEFAULT AMAN)
        $limit = (int) $request->query('limit', 10);
        $page  = (int) $request->query('page', 1);

        $paginator = Review::latest()->paginate($limit, ['*'], 'page', $page);

        // 🔹 Masking data (per item, bukan collection besar)
        $data = collect($paginator->items())->map(function ($r) {
            return [
                'id'           => $r->id,
                'order_id'     => substr($r->order_id, 0, 3)
                    . str_repeat('x', max(strlen($r->order_id) - 6, 0))
                    . substr($r->order_id, -3),
                'whatsapp'     => substr($r->whatsapp, 0, 3)
                    . str_repeat('*', max(strlen($r->whatsapp) - 6, 0))
                    . substr($r->whatsapp, -3),
                'user_id'      => null,
                'product_name' => $r->product_name,
                'product'      => $r->product,
                'comment'      => $r->comment,
                'rating'       => $r->rating,
                'created_at'   => $r->created_at->format('d M Y, H:i:s'),
            ];
        });

        return response()->json([
            'error' => false,
            'code' => 200,
            'message' => 'Success',
            'data' => $data,
            'pagination' => [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'totalRows' => $paginator->total(),
                'totalPages' => $paginator->lastPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'     => 'required|string|max:100',
            'user_id'      => 'nullable|integer|exists:users,id',
            'whatsapp'     => 'required|string|max:30',
            'product_name' => 'required|string|max:150',
            'product'      => 'required|string|max:150',
            'comment'      => 'required|string|max:500',
            'rating'       => 'required|integer|min:1|max:5',
        ]);

        if (Review::where('order_id', $validated['order_id'])->exists()) {
            return response()->json([
                'status'  => false,
                'message' => 'Review untuk order ini sudah ada.',
            ], 409);
        }

        $review = Review::create($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Review berhasil disimpan.',
            'data'    => [
                'product_name' => $review->product_name,
                'product'      => $review->product,
                'comment'      => $review->comment,
                'rating'       => $review->rating,
                'created_at'   => $review->created_at->format('d M Y, H:i:s'),
            ],
        ]);
    }

    public function overview(Request $request)
    {
        $productName = $request->query('product_name');

        if (!$productName) {
            return response()->json([
                'error' => true,
                'code' => 400,
                'message' => 'product_name wajib diisi',
                'data' => null
            ], 400);
        }

        // Ambil jumlah per rating (1–5)
        $ratings = Review::where('product_name', $productName)
            ->select('rating', DB::raw('COUNT(*) as total'))
            ->groupBy('rating')
            ->get()
            ->keyBy('rating');

        // Normalisasi rating 1–5 (pasti ada semua)
        $normalized = collect([5, 4, 3, 2, 1])->map(function ($star) use ($ratings) {
            return [
                'rating' => $star,
                'total'  => $ratings[$star]->total ?? 0
            ];
        });

        // Hitung total & weighted average
        $totalReviews = $normalized->sum('total');

        $totalScore = $normalized->sum(function ($r) {
            return $r['rating'] * $r['total'];
        });

        $averageRaw = $totalReviews > 0
            ? $totalScore / $totalReviews
            : 0;

        return response()->json([
            'error' => false,
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'ratings' => $normalized->values(),
                'total' => $totalReviews,
                'average_raw' => round($averageRaw, 4),
                'average' => round($averageRaw, 2)
            ]
        ]);
    }


    public function latest(Request $request)
    {
        $productName = $request->query('product_name');
        $limit = (int) $request->query('limit', 6); // ✅ default 5 (mobile)

        if (!$productName) {
            return response()->json([
                'status' => false,
                'message' => 'product_name wajib diisi'
            ], 400);
        }

        $reviews = Review::where('product_name', $productName)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'whatsapp' => substr($r->whatsapp, 0, 3)
                        . str_repeat('*', max(strlen($r->whatsapp) - 6, 0))
                        . substr($r->whatsapp, -3),
                    'product' => $r->product,
                    'comment' => $r->comment,
                    'rating' => $r->rating,
                    'created_at' => $r->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $reviews
        ]);
    }

    public function paginated(Request $request)
    {
        $limit = (int) $request->query('limit', 10);
        $page  = (int) $request->query('page', 1);

        $query = Review::latest();

        $total = $query->count();

        $reviews = $query
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'invoiceNumber' =>
                    substr($r->order_id, 0, 2)
                        . str_repeat('x', max(strlen($r->order_id) - 5, 0))
                        . substr($r->order_id, -3),
                    'whatsapp' =>
                    substr($r->whatsapp, 0, 3)
                        . str_repeat('*', max(strlen($r->whatsapp) - 6, 0))
                        . substr($r->whatsapp, -3),
                    'product_name' => $r->product_name,
                    'product' => $r->product,
                    'created_at' => $r->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'error' => false,
            'code' => 200,
            'message' => 'Success',
            'data' => $reviews,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'totalRows' => $total,
                'totalPages' => ceil($total / $limit),
            ]
        ]);
    }
}
