<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormHeader from '@/components/custom/FormHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Spinner } from '@/components/ui/spinner';
import roleRoutes from '@/routes/roles';

interface Permission {
    uuid: string;
    name: string;
}

const props = defineProps<{
    role: {
        data: {
            uuid: string;
            name: string;
            permissions?: Permission[];
        }
    };
    permissionGroups: Record<string, Permission[]>;
}>();

const form = useForm({
    name: props.role.data.name,
    permissions: (props.role.data.permissions ?? []).map((p) => p.name),
});

// Flatten groups so "select all" and "all selected" compare against total count,
// not the number of groups.
const flatPermissions = computed(() =>
    Object.values(props.permissionGroups).flat(),
);

const allSelected = computed(
    () =>
        flatPermissions.value.length > 0 &&
        form.permissions.length === flatPermissions.value.length,
);

const someSelected = computed(
    () => form.permissions.length > 0 && !allSelected.value,
);

const toggleAll = (checked: boolean | 'indeterminate') => {
    form.permissions =
        checked === true ? flatPermissions.value.map((p) => p.name) : [];
};

const toggleOne = (name: string, checked: boolean | 'indeterminate') => {
    if (checked === true) {
        if (!form.permissions.includes(name)) {
            form.permissions.push(name);
        }
    } else {
        form.permissions = form.permissions.filter((p) => p !== name);
    }
};

const submit = () => form.put(roleRoutes.update(props.role.data.uuid).url);
</script>

<template>
    <Head :title="`Edit Role: ${role.data.name}`" />

    <section class="form edit-role">
        <FormHeader :backUrl="roleRoutes.index().url" :title="`Edit Role: ${role.data.name}`" />

        <form @submit.prevent="submit">
            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <Label for="name" class="required">Role</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        type="text"
                        autocomplete="off"
                        placeholder="Role"
                        autofocus
                    />
                    <InputError :message="form.errors.name" />
                </div>
            </div>

            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <Label>Permissions</Label>

                    <div class="flex items-center gap-2 mb-2">
                        <Checkbox
                            id="perm-all"
                            :model-value="allSelected ? true : someSelected ? 'indeterminate' : false"
                            @update:model-value="toggleAll"
                        />
                        <Label for="perm-all" class="font-medium cursor-pointer">Select all</Label>
                    </div>

                    <div v-for="(group, resource) in permissionGroups" :key="resource" class="mb-4">
                        <h3 class="capitalize text-sm mb-2">{{ resource }}</h3>

                        <div class="permissions-grid">
                            <div
                                v-for="p in group"
                                :key="p.uuid"
                                class="flex items-center gap-2"
                            >
                                <Checkbox
                                    :id="`perm-${p.uuid}`"
                                    :model-value="form.permissions.includes(p.name)"
                                    @update:model-value="(v) => toggleOne(p.name, v)"
                                />
                                <Label
                                    :for="`perm-${p.uuid}`"
                                    class="font-normal cursor-pointer"
                                >
                                    {{ p.name }}
                                </Label>
                            </div>
                        </div>
                    </div>

                    <InputError :message="form.errors.permissions" />
                </div>
            </div>

            <div class="submit-buttons">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update Role
                </Button>

                <div>
                    <Link :href="roleRoutes.index().url">
                        <Button type="button" variant="outline">
                            Cancel and return to roles
                        </Button>
                    </Link>
                </div>
            </div>
        </form>
    </section>
</template>