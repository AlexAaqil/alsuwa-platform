<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormHeader from '@/components/custom/FormHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import permissionRoutes from '@/routes/permissions';

const form = useForm({ name: '' });

const submit = () => form.post(permissionRoutes.store.url());
</script>

<template>
    <Head title="Create Permission" />

    <section class="form create-permission">
        <FormHeader :backUrl="permissionRoutes.index().url" title="Create New Permission" />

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
                    <p class="text-xs text-muted-foreground mt-1">
                        Use the format <code>resource.action</code> — e.g. <code>users.create</code>, <code>roles.view</code>.
                    </p>
                    <InputError :message="form.errors.name" />
                </div>
            </div>

            <div class="submit-buttons">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Create Permission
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