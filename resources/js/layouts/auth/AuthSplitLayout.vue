<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

const page = usePage();
const name = page.props.name;

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative grid h-dvh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0"
    >
        <div
            class="relative hidden h-full flex-col bg-muted p-10 text-white lg:flex dark:border-r"
        >
            <!-- image + gradient overlay (nicer than flat black) -->
            <div
                class="absolute inset-0 bg-cover bg-center"
                style="background-image: url('/assets/images/auth-bg.jpg')"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-black/20" />

            <Link
                :href="home()"
                class="relative z-20 flex items-center text-lg font-medium"
            >
                <AppLogoIcon class="mr-2 size-8 fill-current text-white" />
                {{ name }}
            </Link>

            <div class="relative z-20 mt-auto max-w-md space-y-4">
                <blockquote class="space-y-3">
                    <p class="text-xl leading-snug font-medium">
                        "We stopped guessing and now have actual insights to our business data."
                    </p>
                    <footer class="flex items-center gap-3">
                        <div class="size-9 rounded-full bg-white/20" /> <!-- avatar slot -->
                        <div class="text-sm">
                            <p class="font-medium">Alex Wambui</p>
                            <p class="text-zinc-300">Founder, Alsuwa</p>
                        </div>
                    </footer>
                </blockquote>
            </div>
        </div>

        <div class="lg:p-8">
            <div
                class="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[350px]"
            >
                <div class="flex flex-col space-y-2 text-center">
                    <h1 class="text-xl font-medium tracking-tight" v-if="title">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-muted-foreground" v-if="description">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
