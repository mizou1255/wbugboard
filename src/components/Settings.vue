<template>
  <div class="page settings">
    <AppBand page="settings" :title="t('settings')">
      <template #actions>
        <span v-if="dirty" class="unsaved">{{ t("unsaved") }}</span>
        <button type="button" class="btn btn-primary" :disabled="!dirty || saving" @click="save">{{ t("save") }}</button>
      </template>
    </AppBand>

    <p v-if="error" class="empty">
      {{ error }}<br />
      <button type="button" class="btn" @click="load">{{ t("retry") }}</button>
    </p>

    <div v-if="form" class="settings-grid">
      <nav class="side-nav" :aria-label="t('settings')">
        <button v-for="name in SECTIONS" :key="name" type="button" :aria-pressed="section === name" @click="section = name"><component :is="ICONS[name]" :size="17" /> {{ t(`section_${name}`) }}</button>
      </nav>

      <section v-if="section === 'general'" class="panel">
        <label v-for="key in SWITCHES" :key="key" class="switch">
          <input v-model="form.general[key]" type="checkbox" role="switch" />
          <span>{{ t(`option_${key}`) }}<small>{{ t(`option_${key}_help`) }}</small></span>
        </label>
        <label class="field narrow">
          <span>{{ t("default_status") }}</span>
          <select v-model="form.general.defaultStatus">
            <option v-for="status in STATUSES" :key="status" :value="status">{{ statusName(status) }}</option>
          </select>
        </label>
      </section>

      <section v-if="section === 'access'" class="panel">
        <h2>{{ t("team") }}</h2>
        <p>{{ t("team_help") }}</p>
        <ul class="people">
          <li v-for="user in form.team" :key="user.id">
            <PersonAvatar :name="user.name" />
            <span>{{ user.name }}<small>{{ user.email }}</small></span>
            <button type="button" class="icon-btn" :aria-label="t('remove_person', { name: user.name })" @click="form.team = form.team.filter(({ id }) => id !== user.id)"><X :size="16" /></button>
          </li>
        </ul>
        <UserSearch :exclude="form.team" @pick="form.team.push($event)" />

        <h2>{{ t("client_roles") }}</h2>
        <p>{{ t("client_roles_help") }}</p>
        <div class="columns">
          <label v-for="role in data.roles" :key="role.slug" class="check"><input v-model="form.allowed_roles" type="checkbox" :value="role.slug" /> <span>{{ role.name }}</span></label>
        </div>

      </section>

      <section v-if="section === 'emails'" class="panel">
        <label class="field">
          <span>{{ t("recipient") }}</span>
          <input v-model="form.email.recipient" type="email" :placeholder="data.admin_email" />
          <small>{{ t("recipient_help") }}</small>
        </label>
        <p>{{ t("variables_help") }} <code v-for="name in VARIABLES" :key="name">{{ "{" + name + "}" }}</code></p>
        <details v-for="(template, event) in form.email.templates" :key="event" class="more">
          <summary>{{ t(`email_${event}`) }}<span v-if="!template.enabled" class="off">{{ t("disabled") }}</span></summary>
          <label class="switch"><input v-model="template.enabled" type="checkbox" role="switch" /> <span>{{ t("send_this_email") }}</span></label>
          <label class="field"><span>{{ t("subject") }}</span><input v-model="template.subject" type="text" /></label>
          <div class="field"><span>{{ t("message") }}</span><RichText v-model="template.body" :label="t('message')" /></div>
        </details>
      </section>

      <section v-if="section === 'priorities'" class="panel">
        <p>{{ t("priorities_help") }}</p>
        <ol class="people">
          <li v-for="(priority, index) in form.priorities" :key="index">
            <input v-model="priority.name" type="text" maxlength="100" :aria-label="t('priority_name')" />
            <button type="button" class="icon-btn" :disabled="!index" :aria-label="t('move_up')" :title="t('move_up')" @click="swap(index, index - 1)"><ArrowUp :size="16" /></button>
            <button type="button" class="icon-btn" :disabled="index === form.priorities.length - 1" :aria-label="t('move_down')" :title="t('move_down')" @click="swap(index, index + 1)"><ArrowDown :size="16" /></button>
            <button type="button" class="icon-btn" :disabled="form.priorities.length === 1" :aria-label="t('delete')" :title="t('delete')" @click="form.priorities.splice(index, 1)"><Trash2 :size="16" /></button>
          </li>
        </ol>
        <button type="button" class="btn" @click="form.priorities.push({ id: 0, name: '' })"><Plus :size="16" /> {{ t("add_priority") }}</button>
      </section>

      <section v-if="section === 'pro'" class="panel pro-panel">
        <h2>{{ t("pro_title") }}</h2>
        <p>{{ t("pro_intro") }}</p>
        <ul class="pro-list">
          <li v-for="feature in PRO_FEATURES" :key="feature"><Check :size="18" /> {{ t(`pro_${feature}`) }}</li>
        </ul>
        <p>{{ t("pro_upgrade") }}</p>
        <div><a class="btn btn-primary" :href="config.proUrl" target="_blank" rel="noopener">{{ t("pro_discover") }}</a></div>
      </section>
    </div>
    <Feedback />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, ref } from "vue";
import { ArrowDown, ArrowUp, Mail, Plus, Settings2, SignalHigh, Trash2, Users, X } from "@lucide/vue";
import { Check, Sparkles } from "@lucide/vue";
import { api, config, t } from "@/js/api";
import { ask, attempt, toast } from "@/js/feedback";
import { STATUSES, statusName } from "@/js/format";
import AppBand from "@/components/AppBand.vue";
import Feedback from "@/components/Feedback.vue";
import PersonAvatar from "@/components/PersonAvatar.vue";
import RichText from "@/components/RichText.vue";
import UserSearch from "@/components/UserSearch.vue";

const SECTIONS = ["general", "access", "emails", "priorities", "pro"];
const ICONS = { general: Settings2, access: Users, emails: Mail, priorities: SignalHigh, pro: Sparkles };
const SWITCHES = ["activatePlugin", "clientChangeStatus", "clientDeleteTicket", "maintenanceMode", "deleteDataOnUninstall"];
const PRO_FEATURES = ["admin", "guests", "files", "filters", "time", "notify", "integrations", "context"];
const VARIABLES = ["ticket_id", "ticket_title", "ticket_url", "page_url", "status", "priority", "assignee", "actor", "comment", "site_name"];

// Le lien « Licence » de l'écran des extensions ouvre directement sa section.
const section = ref(SECTIONS.find((name) => location.hash === `#${name}`) ?? "general");
const data = ref(null);
const form = ref(null);
const saved = ref("");
const error = ref("");
const saving = ref(false);

const dirty = computed(() => form.value !== null && JSON.stringify(form.value) !== saved.value);

function fill(result) {
  const { general, email, priorities, allowed_roles, team } = result;
  let values = { general, email, priorities, allowed_roles, team };
  data.value = result;
  form.value = JSON.parse(JSON.stringify(values));
  saved.value = JSON.stringify(form.value);
}

async function load() {
  error.value = "";
  try {
    fill(await api("/settings"));
  } catch (failure) {
    error.value = failure.message;
  }
}
load();

async function save() {
  saving.value = true;
  const result = await attempt(() => api("/settings", { method: "POST", body: form.value }), "saved");
  saving.value = false;
  if (result) fill(result);
}

const warn = (event) => dirty.value && event.preventDefault();
window.addEventListener("beforeunload", warn);
onBeforeUnmount(() => window.removeEventListener("beforeunload", warn));

function swap(from, to) {
  const list = form.value.priorities;
  [list[from], list[to]] = [list[to], list[from]];
}

</script>
