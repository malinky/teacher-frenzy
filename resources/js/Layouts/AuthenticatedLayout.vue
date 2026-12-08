<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashToast from '@/Components/FlashToast.vue';
import VoicePicker from '@/Components/VoicePicker.vue';
import { soundOn } from '@/lib/speech';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen pb-16">
        <nav class="chalk border-b-8 border-amber-700 text-white shadow-lg">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
                <Link :href="route('dashboard')">
                    <ApplicationLogo />
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        :href="route('dashboard')"
                        class="hidden rounded-full px-4 py-2 text-lg font-bold hover:bg-white/10 sm:inline-block"
                    >
                        🏫 My Classes
                    </Link>

                    <button
                        type="button"
                        class="rounded-full px-3 py-2 text-2xl hover:bg-white/10"
                        :title="soundOn ? 'Turn sound off' : 'Turn sound on'"
                        @click="soundOn = !soundOn"
                    >
                        {{ soundOn ? '🔊' : '🔇' }}
                    </button>

                    <VoicePicker v-if="soundOn" />

                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-lg font-bold hover:bg-white/20"
                            >
                                👩‍🏫 <span class="hidden sm:inline">{{ $page.props.auth.user.name }}</span>
                            </button>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('profile.edit')">Profile</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Log Out</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="mx-auto max-w-6xl px-4 pt-8">
            <slot name="header" />
        </header>

        <main class="mx-auto max-w-6xl px-4 pt-6">
            <slot />
        </main>

        <FlashToast />
    </div>
</template>
