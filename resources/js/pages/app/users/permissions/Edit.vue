<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormHeader from '@/components/custom/FormHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import permissionRoutes from '@/routes/permissions';

const props = defineProps<{
    permission: {
        data: {
            uuid: string;
            name: string;
            guard_name: string;
            roles_count: number;
        }
    };
}>();

const form = useForm({ name: props.permission.data.name });

const submit = () => form.put(permissionRoutes.update(props.permission.data.uuid).url);
</script>

<template>
    <Head :title="`Edit Permission: ${permission.data.name}`" />

    <section class="form edit-permission">
        <FormHeader :backUrl="permissionRoutes.index().url" :title="`Edit Permission: ${permission.data.name}`" />

        <div
            v-if="permission.data.roles_count > 0"
            class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 mb-4"
        >
            <strong>Heads up:</strong> this permission is assigned to
            {{ permission.data.roles_count }} role{{ permission.data.roles_count === 1 ? '' : 's' }}.
            Renaming it will break any hard-coded <code>can('{{ permission.data.name }}')</code>
            checks in the codebase — you'll need to update them manually.
        </div>

        <form @submit.prevent="submit">
            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <Label for="name" class="required">Permission Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        type="text"
                        autocomplete="off"
                        placeholder="e.g. users.create"
                        autofocus
                    />
                    <InputError :message="form.errors.name" />
                </div>
            </div>

            <div class="submit-buttons">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update Permission
                </Button>

                <div>
                    <Link :href="permissionRoutes.index().url">
                        <Button type="button" variant="outline">
                            Cancel and return to permissions
                        </Button>
                    </Link>
                </div>
            </div>
        </form>
    </section>
</template>