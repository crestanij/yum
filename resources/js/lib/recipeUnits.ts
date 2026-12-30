import type { RecipeIngredient, RecipeStep } from '@/types';

export type UnitSystem = 'original' | 'metric' | 'imperial';

const FRACTIONS: Array<[number, string]> = [
    [1 / 8, '⅛'],
    [1 / 4, '¼'],
    [1 / 3, '⅓'],
    [3 / 8, '⅜'],
    [1 / 2, '½'],
    [5 / 8, '⅝'],
    [2 / 3, '⅔'],
    [3 / 4, '¾'],
    [7 / 8, '⅞'],
];

export function formatQuantity(value: number): string {
    if (!Number.isFinite(value) || value <= 0) return '';

    if (value >= 10) {
        return Number(value.toFixed(1)).toString();
    }

    const whole = Math.floor(value);
    const remainder = value - whole;

    if (remainder < 0.04) {
        return whole > 0 ? String(whole) : '';
    }
    if (remainder > 0.96) {
        return String(whole + 1);
    }

    for (const [frac, glyph] of FRACTIONS) {
        if (Math.abs(remainder - frac) < 0.045) {
            return whole > 0 ? `${whole}${glyph}` : glyph;
        }
    }

    return Number(value.toFixed(2)).toString();
}

export function formatOvenTemp(tempC: number | null | undefined, system: UnitSystem): string | null {
    if (!tempC || tempC <= 0) return null;
    if (system === 'imperial') {
        const f = Math.round(((tempC * 9) / 5 + 32) / 5) * 5;
        return `${f}°F`;
    }
    return `${tempC}°C`;
}

export function convertStepTemperatures(text: string, system: UnitSystem): string {
    if (system === 'original') return text;

    if (system === 'imperial') {
        return text.replace(/(\d{2,3})\s*°?\s*C\b/gi, (_, cStr) => {
            const c = Number(cStr);
            if (!Number.isFinite(c) || c < 40 || c > 350) return `${cStr}°C`;
            const f = Math.round(((c * 9) / 5 + 32) / 5) * 5;
            return `${f}°F`;
        });
    }

    return text.replace(/(\d{3})\s*°?\s*F\b/gi, (_, fStr) => {
        const f = Number(fStr);
        if (!Number.isFinite(f) || f < 100 || f > 600) return `${fStr}°F`;
        const c = Math.round((((f - 32) * 5) / 9) / 5) * 5;
        return `${c}°C`;
    });
}

export function formatIngredientDisplay(
    ingredient: RecipeIngredient,
    scale: number,
    system: UnitSystem,
): { quantityLabel: string; unitLabel: string } {
    let qty = ingredient.quantity;
    let unit = (ingredient.unit ?? '').trim();

    if (qty === null || qty === undefined) {
        return {
            quantityLabel: ingredient.quantity_text ?? '',
            unitLabel: unit,
        };
    }

    let scaled = qty * scale;
    const u = unit.toLowerCase();

    if (system === 'metric') {
        if (u === 'oz' || u === 'ounce' || u === 'ounces') {
            scaled = scaled * 28.3495;
            unit = 'g';
            if (scaled >= 1000) {
                scaled = scaled / 1000;
                unit = 'kg';
            } else {
                scaled = Math.round(scaled);
            }
        } else if (u === 'lb' || u === 'lbs' || u === 'pound' || u === 'pounds') {
            scaled = scaled * 453.592;
            unit = 'g';
            if (scaled >= 1000) {
                scaled = scaled / 1000;
                unit = 'kg';
            } else {
                scaled = Math.round(scaled);
            }
        } else if (u === 'cup' || u === 'cups') {
            scaled = Math.round((scaled * 250) / 5) * 5;
            unit = 'ml';
            if (scaled >= 1000) {
                scaled = scaled / 1000;
                unit = 'l';
            }
        } else if (u === 'fl oz' || u === 'fl. oz') {
            scaled = Math.round((scaled * 29.5735) / 5) * 5;
            unit = 'ml';
        }
    } else if (system === 'imperial') {
        if (u === 'g' || u === 'gram' || u === 'grams') {
            scaled = scaled / 28.3495;
            unit = 'oz';
            if (scaled >= 16) {
                scaled = scaled / 16;
                unit = 'lb';
            }
        } else if (u === 'kg' || u === 'kilogram' || u === 'kilograms') {
            scaled = scaled * 2.20462;
            unit = 'lb';
        } else if (u === 'ml' || u === 'millilitre' || u === 'milliliter') {
            if (scaled >= 60) {
                scaled = scaled / 250;
                unit = scaled === 1 ? 'cup' : 'cups';
            } else {
                scaled = scaled / 29.5735;
                unit = 'fl oz';
            }
        } else if (u === 'l' || u === 'litre' || u === 'liter') {
            scaled = scaled * 4;
            unit = 'cups';
        }
    }

    if (scale === 1 && system === 'original' && ingredient.quantity_text) {
        return {
            quantityLabel: ingredient.quantity_text,
            unitLabel: unit,
        };
    }

    return {
        quantityLabel: formatQuantity(scaled),
        unitLabel: unit,
    };
}

export function formatMinutes(minutes: number | null | undefined): string {
    if (!minutes || minutes <= 0) return '';
    if (minutes < 60) return `${minutes} min`;
    const hrs = Math.floor(minutes / 60);
    const rem = minutes % 60;
    return rem > 0 ? `${hrs}h ${rem}m` : `${hrs}h`;
}

export function buildShareText(params: {
    title: string;
    sourceName?: string | null;
    servings?: number | null;
    servingsUnit?: string | null;
    prepMinutes?: number | null;
    cookMinutes?: number | null;
    ovenTempC?: number | null;
    ingredients: RecipeIngredient[];
    steps: RecipeStep[];
    tips?: string | null;
    shareUrl?: string | null;
    scale?: number;
    system?: UnitSystem;
}): string {
    const scale = params.scale ?? 1;
    const system = params.system ?? 'original';
    const lines: string[] = [];

    lines.push(params.title);
    if (params.sourceName) lines.push(`From: ${params.sourceName}`);

    const meta: string[] = [];
    if (params.prepMinutes) meta.push(`Prep ${formatMinutes(params.prepMinutes)}`);
    if (params.cookMinutes) meta.push(`Cook ${formatMinutes(params.cookMinutes)}`);
    if (params.servings) {
        const scaledServings = formatQuantity(params.servings * scale);
        meta.push(`Makes ${scaledServings}${params.servingsUnit ? ' ' + params.servingsUnit : ''}`);
    }
    const oven = formatOvenTemp(params.ovenTempC, system);
    if (oven) meta.push(`Oven ${oven}`);
    if (meta.length) lines.push(meta.join(' • '));

    lines.push('', 'Ingredients:');
    let lastIngSection: string | null = null;
    for (const ing of params.ingredients) {
        if (ing.section && ing.section !== lastIngSection) {
            lines.push(`\n${ing.section}:`);
            lastIngSection = ing.section;
        }
        const { quantityLabel, unitLabel } = formatIngredientDisplay(ing, scale, system);
        const prefix = [quantityLabel, unitLabel].filter(Boolean).join(' ');
        const note = ing.note ? `, ${ing.note}` : '';
        lines.push(`- ${prefix ? prefix + ' ' : ''}${ing.name}${note}`);
    }

    lines.push('', 'Method:');
    params.steps.forEach((step, idx) => {
        lines.push(`${idx + 1}. ${convertStepTemperatures(step.instruction, system)}`);
    });

    if (params.tips) {
        lines.push('', `Tips: ${params.tips}`);
    }

    if (params.shareUrl) {
        lines.push('', `View recipe card: ${params.shareUrl}`);
    }

    return lines.join('\n');
}
