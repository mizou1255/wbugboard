<template>
  <section class="welcome">
    <h2>{{ t("welcome_title") }}</h2>
    <ol>
      <li>
        <div class="scene scene-aim"><i></i><i></i><i></i><b></b></div>
        <strong>{{ t("welcome_aim") }}</strong>
        <p>{{ t("welcome_aim_help") }}</p>
      </li>
      <li>
        <div class="scene scene-tell"><i></i><i></i><span class="marker is-new">!</span></div>
        <strong>{{ t("welcome_tell") }}</strong>
        <p>{{ t("welcome_tell_help") }}</p>
      </li>
      <li>
        <div class="scene scene-follow"><span v-for="status in ['new', 'in_progress', 'resolved']" :key="status" class="status" :class="`is-${status}`">{{ statusName(status) }}</span></div>
        <strong>{{ t("welcome_follow") }}</strong>
        <p>{{ t("welcome_follow_help") }}</p>
      </li>
    </ol>
    <a class="btn btn-primary" :href="config.siteUrl">{{ t("open_site") }}</a>
  </section>
</template>

<script setup>
import { config, t } from "@/js/api";
import { statusName } from "@/js/format";
</script>
