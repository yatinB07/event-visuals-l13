export interface EventCard {
    id: string;
    title: string;
    description: string;
    status: 'draft' | 'published' | 'cancelled' | 'sold_out';
    type: string;
    location_label: string;
    timezone: string;
    latitude: number;
    longitude: number;
    starts_at: number;
    ends_at: number | null;
    venue_name: string;
    capacity: number | null;
    min_price: number | null;
    currency: string;
    image_urls: string[];
    tags: string[];
}

export interface EventListingResponse {
    data: EventCard[];
    current_page: number;
    last_page: number;
    total: number;
    stats?: { ms: number; bytes: number };
}

export interface EventFilters {
    status: string;
    from: string;
    to: string;
    location: string;
}
