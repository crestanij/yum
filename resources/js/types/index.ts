export interface UserSummary {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
}

export interface CategoryItem {
    id: number;
    name: string;
    slug: string;
    icon: string;
    sort_order?: number;
    recipes_count?: number;
}

export interface SourceItem {
    id: number;
    name: string;
    slug: string;
    type: 'family' | 'friend' | 'book' | 'website' | 'original';
    notes?: string | null;
    recipes_count?: number;
}

export interface TagItem {
    id: number;
    name: string;
    slug: string;
    recipes_count?: number;
}

export interface RecipeIngredient {
    section?: string | null;
    quantity?: number | null;
    quantity_text?: string | null;
    unit?: string | null;
    name: string;
    note?: string | null;
}

export interface RecipeStep {
    section?: string | null;
    instruction: string;
    timer_minutes?: number | null;
}

export interface RecipePhotoItem {
    id?: number;
    path: string;
    url: string;
    kind?: string;
    caption?: string | null;
}

export interface RecipeLogItem {
    id: number;
    cooked_at: string;
    rating: number | null;
    notes: string | null;
    photo_url: string | null;
    user_name: string;
    created_at: string;
}

export interface RecipeCard {
    id: number;
    slug: string;
    title: string;
    description: string | null;
    category: CategoryItem | null;
    source: SourceItem | null;
    tags: TagItem[];
    prep_minutes: number | null;
    cook_minutes: number | null;
    total_minutes: number | null;
    servings: number | null;
    servings_unit: string | null;
    is_favorite: boolean;
    cover_url: string | null;
    logs_count: number;
    photos_count: number;
    avg_rating: number | null;
    last_cooked_at: string | null;
    added_by: string | null;
    created_at: string;
}

export interface RecipeDetail {
    id: number;
    slug: string;
    title: string;
    description: string | null;
    category: CategoryItem | null;
    source: SourceItem | null;
    source_note: string | null;
    source_url: string | null;
    tags: TagItem[];
    prep_minutes: number | null;
    cook_minutes: number | null;
    total_minutes: number | null;
    servings: number | null;
    servings_unit: string | null;
    oven_temp_c: number | null;
    ingredients: RecipeIngredient[];
    steps: RecipeStep[];
    tips: string | null;
    is_favorite: boolean;
    cover_url: string | null;
    share_token: string | null;
    share_url: string | null;
    added_by: string | null;
    created_at: string;
    updated_at: string;
    photos: RecipePhotoItem[];
    logs: RecipeLogItem[];
}

export interface AiStatus {
    provider: string;
    model: string;
    configured: boolean;
    label: string;
}

export interface SharedPageProps {
    [key: string]: unknown;
    app: {
        name: string;
        version: string;
        buildSha: string;
        buildDate: string;
    };
    auth: {
        user: UserSummary | null;
    };
    canRegister: boolean;
    aiStatus: AiStatus;
    flash: {
        success?: string | null;
        error?: string | null;
        status?: string | null;
    };
}
