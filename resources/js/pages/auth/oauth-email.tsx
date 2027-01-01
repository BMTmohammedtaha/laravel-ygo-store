import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function OAuthEmail() {
    return (
        <>
            <Head title="Complete TikTok sign-in" />
            <div className="space-y-4">
                <div>
                    <h1 className="text-xl font-semibold">
                        Complete your TikTok sign-in
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        TikTok does not provide an email address. Enter one and
                        verify it to finish creating your customer account.
                    </p>
                </div>
                <Form
                    action="/login/oauth/tiktok/complete-email"
                    method="post"
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="space-y-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoComplete="email"
                                />
                                <InputError message={errors.email} />
                            </div>
                            <Button disabled={processing}>
                                Send verification email
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

OAuthEmail.layout = {
    title: 'Complete sign-in',
    description: 'Verify your email to finish creating a customer account.',
};
