import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type UserRow = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    role: string | null;
};

function RoleSelect({
    id,
    roles,
    defaultValue,
    error,
}: {
    id: string;
    roles: string[];
    defaultValue?: string;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>Role</Label>
            <Select name="role" defaultValue={defaultValue}>
                <SelectTrigger id={id}>
                    <SelectValue placeholder="Select role" />
                </SelectTrigger>
                <SelectContent>
                    {roles.map((role) => (
                        <SelectItem key={role} value={role}>
                            {role}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}

function CreateUserDialog({ roles }: { roles: string[] }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>Add user</Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Add user</DialogTitle>
                <DialogDescription>
                    Create a team account with exactly one role.
                </DialogDescription>
                <Form
                    {...UserController.store.form()}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="new-name">Name</Label>
                                <Input id="new-name" name="name" required />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="new-email">Email</Label>
                                <Input
                                    id="new-email"
                                    type="email"
                                    name="email"
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="new-password">Password</Label>
                                <PasswordInput
                                    id="new-password"
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="new-password-confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="new-password-confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                />
                            </div>
                            <RoleSelect
                                id="new-role"
                                roles={roles}
                                error={errors.role}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Create user
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function EditUserDialog({ user, roles }: { user: UserRow; roles: string[] }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Edit
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Edit {user.name}</DialogTitle>
                <Form
                    {...UserController.update.form({ user: user.id })}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor={`name-${user.id}`}>Name</Label>
                                <Input
                                    id={`name-${user.id}`}
                                    name="name"
                                    defaultValue={user.name}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor={`email-${user.id}`}>
                                    Email
                                </Label>
                                <Input
                                    id={`email-${user.id}`}
                                    type="email"
                                    name="email"
                                    defaultValue={user.email}
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>
                            <RoleSelect
                                id={`role-${user.id}`}
                                roles={roles}
                                defaultValue={user.role ?? undefined}
                                error={errors.role}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Save changes
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ResetPasswordDialog({ user }: { user: UserRow }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Reset password
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Reset password for {user.name}</DialogTitle>
                <Form
                    {...UserController.resetPassword.form({ user: user.id })}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor={`password-${user.id}`}>
                                    New password
                                </Label>
                                <PasswordInput
                                    id={`password-${user.id}`}
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label
                                    htmlFor={`password-confirmation-${user.id}`}
                                >
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id={`password-confirmation-${user.id}`}
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Reset password
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function UsersIndex({
    users,
    roles,
}: {
    users: UserRow[];
    roles: string[];
}) {
    return (
        <>
            <Head title="Users" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Users"
                        description="Manage team accounts, roles, and access."
                    />
                    <CreateUserDialog roles={roles} />
                </div>

                <div className="divide-y rounded-xl border bg-card shadow-sm">
                    {users.map((user) => (
                        <div
                            key={user.id}
                            className="flex flex-wrap items-center justify-between gap-3 p-4 transition-colors hover:bg-muted/40"
                        >
                            <div className="min-w-0">
                                <p className="truncate font-medium">
                                    {user.name}
                                </p>
                                <p className="truncate text-sm text-muted-foreground">
                                    {user.email}
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <Badge
                                    variant="secondary"
                                    className="bg-accent text-accent-foreground"
                                >
                                    {user.role ?? 'no role'}
                                </Badge>
                                <Badge
                                    variant="outline"
                                    className={
                                        user.is_active
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                            : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
                                    }
                                >
                                    {user.is_active ? 'Active' : 'Inactive'}
                                </Badge>
                                <EditUserDialog user={user} roles={roles} />
                                <ResetPasswordDialog user={user} />
                                <Form
                                    {...UserController.updateStatus.form({
                                        user: user.id,
                                    })}
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="is_active"
                                                value={
                                                    user.is_active ? '0' : '1'
                                                }
                                            />
                                            <Button
                                                type="submit"
                                                size="sm"
                                                variant={
                                                    user.is_active
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                                disabled={processing}
                                            >
                                                {user.is_active
                                                    ? 'Deactivate'
                                                    : 'Activate'}
                                            </Button>
                                            <InputError
                                                message={errors.is_active}
                                            />
                                        </>
                                    )}
                                </Form>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
