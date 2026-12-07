<script setup lang="ts">
import { CheckCircle2, XCircle } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';

defineProps<{
    active: boolean;
}>();
</script>

<template>
    <Badge
        variant="outline"
        :class="
            active
                ? 'border-success/40 bg-success/10 text-success'
                : 'border-border bg-muted text-muted-foreground'
        "
    >
        <CheckCircle2 v-if="active" aria-hidden="true" />
        <XCircle v-else aria-hidden="true" />
        {{ active ? 'Aktif' : 'Nonaktif' }}
    </Badge>
</template>
