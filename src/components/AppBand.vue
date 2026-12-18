<template>
  <header class="band on-dark">
    <div class="band-top">
      <span class="logo"><b>!</b> WBugBoard</span>
      <nav :aria-label="t('navigation')">
        <a v-for="item in pages" :key="item.name" :href="item.url" :aria-current="item.name === page ? 'page' : undefined">{{ item.label }}</a>
      </nav>
      <button type="button" class="icon-btn" :title="themeLabel" :aria-label="themeLabel" @click="toggleTheme">
        <component :is="theme === 'dark' ? Sun : Moon" :size="18" />
      </button>
    </div>
    <div class="band-title">
      <h1>{{ title }}</h1>
      <div class="page-actions"><slot name="actions" /></div>
    </div>
    <slot />
  </header>
</template>

<script setup>
import { computed } from "vue";
import { Moon, Sun } from "@lucide/vue";
import { config, t } from "@/js/api";
import { theme, toggleTheme } from "@/js/mount";

defineProps({ page: { type: String, required: true }, title: { type: String, required: true } });

const pages = [
  { name: "tickets", label: t("tickets"), url: config.boardUrl },
  ...(config.user.manager ? [{ name: "settings", label: t("settings"), url: `${config.boardUrl}-app-settings` }] : []),
];
const themeLabel = computed(() => t(theme.value === "dark" ? "light_theme" : "dark_theme"));
</script>
