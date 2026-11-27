<script setup>
import { money } from '../api';

defineProps({ quote: { type: Object, required: true } });
</script>

<template>
    <table>
        <tbody>
            <tr v-for="line in quote.lines" :key="line.part_id">
                <td>{{ line.name }} <small>{{ line.sku }}</small></td>
                <td class="num">{{ line.quantity }} × {{ money(line.unit_price_cents) }}</td>
                <td class="num">{{ money(line.line_total_cents) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Доставка</td>
                <td class="num">{{ money(quote.delivery_cents) }}</td>
            </tr>
            <tr class="total">
                <td colspan="2">Итого</td>
                <td class="num">{{ money(quote.total_cents) }}</td>
            </tr>
        </tfoot>
    </table>
</template>
