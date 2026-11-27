<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { api } from '../api';
import QuoteSummary from './QuoteSummary.vue';

const props = defineProps({ code: { type: String, required: true } });

const quote = ref(null);
const error = ref('');
const copied = ref(false);
let timer;

// Пока заявка не оплачена, опрашиваем статус: callback приходит асинхронно.
async function load() {
    try {
        quote.value = await api(`/quotes/${props.code}`);
        error.value = '';
    } catch (e) {
        if (e.status === 404 || e.status === 410) {
            quote.value = null;
            error.value = e.status === 404 ? 'Заявка не найдена.' : e.message;
            return;
        }
        error.value = e.message;
    }

    if (quote.value?.status !== 'paid') {
        timer = setTimeout(load, 5000);
    }
}

async function copy() {
    await navigator.clipboard.writeText(quote.value.short_url);
    copied.value = true;
}

const date = (iso) => new Date(iso).toLocaleDateString('ru-RU');

onMounted(load);
onUnmounted(() => clearTimeout(timer));
</script>

<template>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-else-if="!quote">Загрузка…</p>

    <template v-if="quote">
        <h1>Заявка для судна «{{ quote.vessel_name }}»</h1>
        <p role="status">
            <span class="badge" :class="quote.status">{{ quote.status === 'paid' ? 'Оплачена' : 'Черновик' }}</span>
            <span v-if="quote.status === 'draft'" class="muted"> действует до {{ date(quote.expires_at) }}</span>
        </p>

        <QuoteSummary :quote="quote" />

        <div class="row">
            <input :value="quote.short_url" readonly aria-label="Короткая ссылка" />
            <button type="button" class="secondary" @click="copy">{{ copied ? 'Скопировано' : 'Копировать' }}</button>
        </div>
    </template>

    <p><a href="/">Новая заявка</a></p>
</template>
