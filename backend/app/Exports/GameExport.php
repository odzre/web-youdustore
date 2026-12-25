<?php

namespace App\Exports;

use App\Models\Game;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GameExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    public function collection()
    {
        return Game::with('category')->orderBy('sort', 'asc')->orderBy('title', 'asc')->get();
    }

    public function map($game): array
    {
        return [
            $game->id,
            $game->image ? asset("storage/{$game->image}") : '',
            $game->banner ? asset("storage/{$game->banner}") : '',
            $game->logo ? asset("storage/{$game->logo}") : '',
            $game->character ? asset("storage/{$game->character}") : '',
            $game->title,
            $game->developers,
            $game->brand,
            is_array($game->vendors) ? implode(', ', $game->vendors) : ($game->vendors ?? ''),
            is_array($game->brands) ? implode(', ', $game->brands) : ($game->brands ?? ''),
            is_array($game->types) ? implode(', ', $game->types) : ($game->types ?? ''),
            $game->category_id,
            $game->category->title ?? '',
            $game->slug,
            $game->description,
            $game->status,
            $game->populer,
            $game->allow_multi_quantity ? 1 : 0,
            $game->sort,
        ];
    }

    public function headings(): array
    {
        return [
            'id',
            'image',
            'banner',
            'logo',
            'character',
            'title',
            'developers',
            'brand',
            'vendors',
            'brands',
            'types',
            'category_id',
            'category_name',
            'slug',
            'description',
            'status',
            'populer',
            'allow_multi_quantity',
            'sort',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 11]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // id
            'B' => 40,  // image
            'C' => 40,  // banner
            'D' => 40,  // logo
            'E' => 40,  // character
            'F' => 30,  // title
            'G' => 20,  // developers
            'H' => 25,  // brand
            'I' => 25,  // vendors
            'J' => 25,  // brands
            'K' => 20,  // types
            'L' => 12,  // category_id
            'M' => 25,  // category_name
            'N' => 30,  // slug
            'O' => 50,  // description
            'P' => 8,   // status
            'Q' => 8,   // populer
            'R' => 18,  // allow_multi_quantity
            'S' => 6,   // sort
        ];
    }
}
