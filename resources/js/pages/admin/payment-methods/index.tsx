import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

type PaymentMethodItem = {
    key: string;
    name: string;
    enabled: boolean;
    configurable_instructions: boolean;
    description: string;
};

type Props = {
    methods: PaymentMethodItem[];
    enabled_methods: string[];
    manual_instructions: string;
};

export default function AdminPaymentMethodsIndex({
    methods,
    enabled_methods,
    manual_instructions,
}: Props) {
    const form = useForm({
        enabled_methods,
        manual_instructions,
    });

    const toggleMethod = (key: string, checked: boolean) => {
        if (checked) {
            if (!form.data.enabled_methods.includes(key)) {
                form.setData('enabled_methods', [
                    ...form.data.enabled_methods,
                    key,
                ]);
            }
        } else {
            form.setData(
                'enabled_methods',
                form.data.enabled_methods.filter((item) => item !== key),
            );
        }
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/admin/payment-methods');
    };

    return (
        <>
            <Head title="Payment methods" />
            <main className="mx-auto w-full max-w-3xl space-y-6">
                <header>
                    <h1 className="text-2xl font-semibold">Payment methods</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Enable or disable available checkout payment gateways.
                        At least one must stay enabled.
                    </p>
                </header>

                <form
                    onSubmit={submit}
                    className="space-y-6 rounded-lg border p-6"
                >
                    <fieldset className="space-y-3">
                        <legend className="text-sm font-medium">
                            Available gateways
                        </legend>
                        {methods.map((method) => {
                            const checked = form.data.enabled_methods.includes(
                                method.key,
                            );
                            return (
                                <div
                                    key={method.key}
                                    className="flex items-start gap-3 rounded-md border p-4"
                                >
                                    <Checkbox
                                        id={`method-${method.key}`}
                                        checked={checked}
                                        onCheckedChange={(value) =>
                                            toggleMethod(
                                                method.key,
                                                value === true,
                                            )
                                        }
                                        className="mt-0.5"
                                    />
                                    <div className="space-y-1">
                                        <Label
                                            htmlFor={`method-${method.key}`}
                                            className="cursor-pointer font-medium"
                                        >
                                            {method.name}
                                        </Label>
                                        <p className="text-xs text-muted-foreground">
                                            {method.description}
                                        </p>
                                    </div>
                                </div>
                            );
                        })}
                        <InputError message={form.errors.enabled_methods} />
                    </fieldset>

                    <div className="space-y-1.5 border-t pt-4">
                        <Label htmlFor="manual_instructions">
                            Manual payment instructions
                        </Label>
                        <textarea
                            id="manual_instructions"
                            rows={4}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            value={form.data.manual_instructions}
                            onChange={(e) =>
                                form.setData(
                                    'manual_instructions',
                                    e.target.value,
                                )
                            }
                        />
                        <InputError message={form.errors.manual_instructions} />
                    </div>

                    <Button type="submit" disabled={form.processing}>
                        Save payment methods
                    </Button>
                </form>
            </main>
        </>
    );
}
