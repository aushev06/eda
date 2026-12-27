export type LunchOption = {
    id: number;
    name: string;
    price: number;
    image_urls: string[];
    in_stock: boolean;
};

export type LunchMenuDay = {
    date: string;
    label: string;
    is_today: boolean;
    options: LunchOption[];
};

export type LunchDay = LunchMenuDay & {
    state: 'off' | 'paused' | 'skipped' | 'open' | 'cooking' | 'none';
    selected_id: number | null;
    selected_name: string | null;
};
