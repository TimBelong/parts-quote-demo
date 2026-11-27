<script setup>
import QuoteForm from './components/QuoteForm.vue';
import SharedQuote from './components/SharedQuote.vue';

// Экранов всего два, поэтому роутер не нужен.
const code = window.location.pathname.match(/^\/q\/([A-Za-z0-9]{12})$/)?.[1];
</script>

<template>
    <SharedQuote v-if="code" :code="code" />
    <QuoteForm v-else />
</template>
