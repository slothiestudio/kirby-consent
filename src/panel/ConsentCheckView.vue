<script setup lang="ts">
import { computed, ref } from "vue";
import { added, framedRequests, type Request } from "./check";

interface PageOption {
  value: string;
  text: string;
}

const props = defineProps<{
  pages: PageOption[];
  ready: boolean;
}>();

const t = (key: string, data?: Record<string, unknown>) =>
  window.panel.t(`slothiestudio.consent.check${key ? "." + key : ""}`, data);

const page = ref(props.pages[0]?.value ?? "");
const running = ref(false);
const before = ref<Request[] | null>(null);
const after = ref<Request[] | null>(null);
const error = ref<string | null>(null);

const columns = computed(() => ({
  host: { label: t("host"), width: "1/4" },
  url: { label: t("url"), width: "5/8" },
  type: { label: t("type"), width: "1/8" },
}));

const summary = computed(() => {
  if (!before.value) return null;
  return before.value.length === 0
    ? { theme: "positive", text: t("clean") }
    : { theme: "negative", text: t("leaks", { count: before.value.length }) };
});

async function run() {
  running.value = true;
  before.value = after.value = error.value = null;
  try {
    before.value = await framedRequests(page.value, "pending");
    after.value = added(before.value, await framedRequests(page.value, "granted"));
  } catch (e) {
    error.value = e instanceof Error ? e.message : String(e);
  } finally {
    running.value = false;
  }
}
</script>

<template>
  <k-panel-inside class="k-consent-check-view">
    <k-header>{{ t("") }}</k-header>

    <k-box theme="info" :text="t('intro')" />
    <k-box v-if="!ready" theme="notice" :text="t('notReady')" />

    <div class="k-consent-check-controls">
      <k-select-input :value="page" :options="pages" :empty="false" @input="page = $event" />
      <k-button
        variant="filled"
        icon="search"
        :disabled="running || !page"
        :text="running ? t('running') : t('run')"
        @click="run"
      />
    </div>

    <k-box v-if="error" theme="negative" :text="error" />
    <k-box v-if="summary" :theme="summary.theme" :text="summary.text" />

    <section v-if="before">
      <k-headline>{{ t("before") }}</k-headline>
      <k-table v-if="before.length" :columns="columns" :rows="before" :index="false" />
      <k-empty v-else icon="check" :text="t('none')" />
    </section>

    <section v-if="after">
      <k-headline>{{ t("after") }}</k-headline>
      <k-table v-if="after.length" :columns="columns" :rows="after" :index="false" />
      <k-empty v-else icon="circle" :text="t('none')" />
    </section>

    <k-text v-if="before" class="k-consent-check-limits">{{ t("limits") }}</k-text>
  </k-panel-inside>
</template>

<style>
.k-consent-check-view .k-box {
  margin-bottom: var(--spacing-6);
}
.k-consent-check-controls {
  display: flex;
  gap: var(--spacing-3);
  align-items: center;
  margin-bottom: var(--spacing-8);
}
.k-consent-check-controls .k-select-input {
  flex: 1;
}
.k-consent-check-view section {
  margin-bottom: var(--spacing-8);
}
.k-consent-check-view .k-headline {
  margin-bottom: var(--spacing-3);
}
.k-consent-check-limits {
  color: var(--color-text-dimmed);
}
</style>
