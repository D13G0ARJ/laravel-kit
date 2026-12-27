<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
</script>

<template>
    <Head title="Bienvenida" />
    <main
        class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center"
    >
        <AppLogoIcon class="size-12 fill-current" />
        <h1 class="text-3xl font-semibold tracking-tight">
            {{ $page.props.name }}
        </h1>
        <Button as-child>
            <Link :href="$page.props.auth.user ? dashboard() : login()">
                Entrar
            </Link>
        </Button>
    </main>
</template>
