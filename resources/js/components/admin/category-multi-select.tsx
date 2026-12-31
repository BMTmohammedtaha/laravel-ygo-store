import { Checkbox } from '@/components/ui/checkbox';

export type CategoryOption = {
    id: number;
    name: string;
    parent_id: number | null;
    depth: number;
};

type Props = {
    categories: CategoryOption[];
    selectedIds: number[];
    onChange: (ids: number[]) => void;
    label?: string;
};

export function CategoryMultiSelect({
    categories,
    selectedIds,
    onChange,
    label = 'Categories',
}: Props) {
    const selectedSet = new Set(selectedIds);

    const toggle = (id: number, checked: boolean) => {
        if (checked) {
            onChange([...selectedIds.filter((x) => x !== id), id]);
        } else {
            onChange(selectedIds.filter((x) => x !== id));
        }
    };

    return (
        <fieldset className="space-y-2">
            <legend className="text-sm font-medium">{label}</legend>
            <p className="text-xs text-muted-foreground">
                Applies only to selected exact categories. Subcategories are not
                included automatically.
            </p>
            <div className="max-h-64 space-y-1.5 overflow-auto rounded-md border p-3">
                {categories.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No categories available.
                    </p>
                ) : (
                    categories.map((category) => {
                        const checked = selectedSet.has(category.id);
                        const checkboxId = `cat-select-${category.id}`;
                        return (
                            <label
                                key={category.id}
                                htmlFor={checkboxId}
                                style={{
                                    paddingLeft: `${category.depth * 16}px`,
                                }}
                                className="flex cursor-pointer items-center gap-2 rounded px-1 py-1 text-sm hover:bg-muted/50"
                            >
                                <Checkbox
                                    id={checkboxId}
                                    checked={checked}
                                    onCheckedChange={(value) =>
                                        toggle(category.id, value === true)
                                    }
                                />
                                <span>{category.name}</span>
                            </label>
                        );
                    })
                )}
            </div>
        </fieldset>
    );
}
