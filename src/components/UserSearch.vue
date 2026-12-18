<template>
  <div class="user-search">
    <label class="field">
      <span>{{ t("add_to_team") }}</span>
      <input v-model="search" type="search" :placeholder="t('search_user')" autocomplete="off" />
    </label>
    <ul v-if="search.trim().length > 1" class="results">
      <li v-for="user in found" :key="user.id">
        <button type="button" @click="pick(user)">{{ user.name }}<small>{{ user.email }}</small></button>
      </li>
      <li v-if="!found.length && !loading" class="note">{{ t("no_user") }}</li>
    </ul>
  </div>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { api, t } from "@/js/api";
import { attempt } from "@/js/feedback";

const props = defineProps({ exclude: { type: Array, required: true } });
const emit = defineEmits(["pick"]);

const search = ref("");
const users = ref([]);
const loading = ref(false);
const found = computed(() => users.value.filter((user) => !props.exclude.some(({ id }) => id === user.id)));

let timer = 0;
let request = 0;
watch(search, (text) => {
  clearTimeout(timer);
  const current = ++request;
  if (text.trim().length < 2) return;
  loading.value = true;
  timer = setTimeout(async () => {
    const result = await attempt(() => api("/users", { query: { search: text.trim() } }));
    if (current !== request) return;
    users.value = result ?? [];
    loading.value = false;
  }, 250);
});

function pick(user) {
  emit("pick", user);
  search.value = "";
  users.value = [];
}
</script>
