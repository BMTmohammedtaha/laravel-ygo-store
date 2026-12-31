import { Form, Head, router } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { Plus, MapPin, Package } from 'lucide-react';
import AddressCard from '@/components/address/card';
import { AddressFields, type AddressForm } from '@/components/address/fields';
import ConfirmDialog from '@/components/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/store/empty-state';
import { InputError } from '@/components/input-error';
import { SeoHead } from '@/components/seo-head';
import { useState } from 'react';

interface AddressView {
  id: number;
  label?: string | null;
  first_name: string;
  last_name: string;
  company?: string | null;
  phone?: string | null;
  line_1: string;
  line_2?: string | null;
  city: string;
  state?: string | null;
  postal_code: string;
  country: string;
  is_default_shipping: boolean;
  is_default_billing: boolean;
  formatted_lines?: string[];
}

interface AddressesIndexProps {
  addresses: AddressView[];
  meta: { title: string; description: string; noindex: boolean };
}

export default function AddressesIndex({ addresses, meta }: AddressesIndexProps) {
  const [showCreate, setShowCreate] = useState(false);
  const [deletingId, setDeletingId] = useState<number | null>(null);
  const { dialog, open, confirm, close } = ConfirmDialog;

  const form = Form<AddressForm>({
    label: '',
    first_name: '',
    last_name: '',
    company: '',
    phone: '',
    line_1: '',
    line_2: '',
    city: '',
    state: '',
    postal_code: '',
    country: 'US',
    save_address: false,
    is_default_shipping: false,
    is_default_billing: false,
  });

  const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/account/addresses', {
      onSuccess: () => {
        form.reset();
        setShowCreate(false);
      },
    });
  };

  const handleDelete = (id: number) => {
    setDeletingId(id);
    confirm('Delete address', 'Are you sure you want to delete this address?', () => {
      router.delete(`/account/addresses/${id}`, {
        onSuccess: () => close(),
      });
    });
  };

  return (
    <>
      <SeoHead title={meta.title} noindex={meta.noindex} />
      <Head title={meta.title} />
      <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header className="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <div>
            <h1 className="text-2xl font-semibold tracking-tight">{meta.title}</h1>
            <p className="text-sm text-muted-foreground">{meta.description}</p>
          </div>
          <Button onClick={() => setShowCreate(true)}>
            <Plus className="mr-2 size-4" />
            Add address
          </Button>
        </header>

        {addresses.length === 0 && !showCreate && (
          <EmptyState icon={MapPin} title="No addresses saved" description="Add your first shipping or billing address." action={<Button onClick={() => setShowCreate(true)}>Add address</Button>} />
        )}

        {showCreate && (
          <Form
            onSubmit={handleSubmit}
            className="mb-8 rounded-lg border p-5"
            initialValues={form.values}
          >
            {({ errors, processing }) => (
              <>
                <h2 className="mb-4 text-lg font-semibold">Add address</h2>
                <AddressFields
                  value={form.values}
                  onChange={form.setData}
                  errors={errors}
                  prefix="address"
                  showSave
                  showDefaults
                />
                <div className="mt-4 flex gap-2">
                  <Button type="submit" disabled={processing}>Save</Button>
                  <Button type="button" variant="outline" onClick={() => { form.reset(); setShowCreate(false); }}>Cancel</Button>
                </div>
              </>
            )}
          </Form>
        )}

        {addresses.length > 0 && (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {addresses.map((address) => (
              <AddressCard key={address.id} address={address} />
            ))}
          </div>
        )}

        <ConfirmDialog
          open={open}
          onOpenChange={close}
          title={dialog.title}
          description={dialog.description}
          confirmLabel="Delete"
          cancelLabel="Cancel"
        />
      </div>
    </>
  );
}