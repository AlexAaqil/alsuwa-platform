<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormHeader from '@/components/custom/FormHeader.vue';
import PhoneInput from '@/components/custom/PhoneInput.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import userRoutes from '@/routes/users';
import { useRole } from '@/composables/useRole';

const { isSuperAdmin } = useRole();

const props = defineProps<{
    user: {
        data: {
            uuid: string;
            name: string;
            phone: string | null;
            email: string;
            status: string;
            roles: { uuid: string; name: string }[];
        };
    };
    statusOptions: { value: string; label: string }[];
    roles: { uuid: string; name: string }[];
}>();

const userData = props.user.data;

const form = useForm({
    name: userData.name,
    email: userData.email,
    phone: userData.phone || '',
    password: '',
    password_confirmation: '',
    status: userData.status,
    roles: userData.roles.map((r) => r.name),
});

const allRolesSelected = computed(
    () => props.roles.length > 0 && form.roles.length === props.roles.length,
);
const someRolesSelected = computed(
    () => form.roles.length > 0 && !allRolesSelected.value,
);

const toggleAllRoles = (checked: boolean | 'indeterminate') => {
    form.roles = checked === true ? props.roles.map((r) => r.name) : [];
};
const toggleRole = (name: string, checked: boolean | 'indeterminate') => {
    if (checked === true) {
        if (!form.roles.includes(name)) form.roles.push(name);
    } else {
        form.roles = form.roles.filter((r) => r !== name);
    }
};

const submit = () => form.put(userRoutes.update(userData.uuid).url);
</script>

<template>
    <Head title="Edit User" />

    <section class="form create-user">
        <FormHeader :backUrl="userRoutes.index().url" title="Edit User" />

        <form @submit.prevent="submit">
            <div class="section-title">Basic Information</div>

            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <Label for="name" class="required">Name</Label>
                    <Input id="name" v-model="form.name" type="text" autofocus autocomplete="name" placeholder="Full name" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="inputs-group">
                    <Label for="email" class="required">Email address</Label>
                    <Input id="email" v-model="form.email" type="email" autocomplete="email" placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>
            </div>

            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <Label for="phone">Phone Number</Label>
                    <PhoneInput
                        id="phone"
                        name="phone"
                        v-model="form.phone"
                        placeholder="Enter phone number"
                    />
                    <InputError :message="form.errors.phone" />
                </div>

                <div class="inputs-group">
                    <Label for="status" class="required">Account Status</Label>
                    <Select v-model="form.status">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select account status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem v-for="o in statusOptions" :key="o.value" :value="o.value">
                                    {{ o.label }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.status" />
                </div>
            </div>

            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <Label for="password" class="required">Password (Leave blank to keep current)</Label>
                    <PasswordInput id="password" v-model="form.password" autocomplete="new-password" placeholder="New Password" />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="inputs-group">
                    <Label for="password_confirmation" class="required">Confirm password</Label>
                    <PasswordInput id="password_confirmation" v-model="form.password_confirmation" autocomplete="new-password" placeholder="Confirm new password" />
                    <InputError :message="form.errors.password_confirmation" />
                </div>
            </div>

            <div class="section-title mt-6">Roles</div>

            <div class="inputs-group-wrapper">
                <div class="inputs-group">
                    <div class="flex items-center gap-2 mb-2">
                        <Checkbox
                            id="role-all"
                            :model-value="allRolesSelected ? true : someRolesSelected ? 'indeterminate' : false"
                            @update:model-value="toggleAllRoles"
                        />
                        <Label for="role-all" class="font-medium cursor-pointer">Select all roles</Label>
                    </div>

                    <div class="permissions-grid">
                        <div v-for="role in roles" :key="role.uuid" class="flex items-center gap-2">
                            <Checkbox
                                v-if="role.name !== 'super_admin' || isSuperAdmin()"
                                :id="`role-${role.uuid}`"
                                :model-value="form.roles.includes(role.name)"
                                @update:model-value="(v) => toggleRole(role.name, v)"
                            />
                            <Label 
                                v-if="role.name !== 'super_admin' || isSuperAdmin()"
                                :for="`role-${role.uuid}`" 
                                class="font-normal cursor-pointer"
                            >
                                {{ role.name }}
                            </Label>
                        </div>
                    </div>

                    <InputError :message="form.errors.roles" />
                </div>
            </div>

            <div class="submit-buttons">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update User
                </Button>

                <Link :href="userRoutes.index().url">
                    <Button type="button" variant="outline">
                        Cancel and return to users
                    </Button>
                </Link>
            </div>
        </form>
    </section>
</template>