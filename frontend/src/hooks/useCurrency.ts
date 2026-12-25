import { useSettings } from "@/context/settings-context";

export function useCurrency() {
    const settings = useSettings();
    const region = settings?.data?.region;

    const currency = region?.currency || "IDR";
    const rate = region?.exchange_rate || 1;

    function format(amount: number) {
        const converted = amount * rate;

        return new Intl.NumberFormat("id-ID", {
            style: "currency",
            currency,
            minimumFractionDigits: 0,
        }).format(converted);
    }

    return { currency, rate, format };
}
