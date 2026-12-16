<script setup lang="ts">
import { Head, setLayoutProps } from "@inertiajs/vue3";
import { watchEffect } from "vue";
import Heading from "@/components/Heading.vue";
import { Badge } from "@/components/ui/badge";
import { index, show } from "@/routes/review";

type ApplicationDetail = {
    id: number;
    organisation: string;
    category: string;
    company_reg_number: string;
    insurance_expires_at: string;
    statement: string;
    status: "pending" | "approved" | "rejected";
    rejection_reason: string | null;
    submitted_at: string;
    decided_at: string | null;
};

type AuditEntry = {
    id: number;
    action: "submitted" | "approved" | "rejected";
    user: string;
    reason: string | null;
    at: string;
};

const props = defineProps<{
    application: ApplicationDetail;
    auditTrail: AuditEntry[];
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: "Review queue", href: index() },
            {
                title: `${props.application.organisation} – ${props.application.category}`,
                href: show(props.application.id),
            },
        ],
    });
});

const statusVariant = {
    pending: "secondary",
    approved: "default",
    rejected: "destructive",
} as const;

const formatDateTime = (date: string): string =>
    new Date(date).toLocaleString("en-GB", {
        dateStyle: "medium",
        timeStyle: "short",
    });

const formatDate = (date: string): string =>
    new Date(date).toLocaleDateString("en-GB", { dateStyle: "medium" });
</script>

<template>
    <Head :title="`Review: ${props.application.organisation}`" />

    <div class="grid gap-6 p-4 lg:grid-cols-3">
        <section class="space-y-6 lg:col-span-2">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    :title="application.organisation"
                    :description="`Application to join ${application.category}`"
                />
                <Badge
                    :variant="statusVariant[application.status]"
                    class="capitalize"
                >
                    {{ application.status }}
                </Badge>
            </div>

            <dl class="grid gap-4 rounded-md border p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">
                        Company registration number
                    </dt>
                    <dd class="font-mono">
                        {{ application.company_reg_number }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Insurance expires</dt>
                    <dd>{{ formatDate(application.insurance_expires_at) }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Submitted</dt>
                    <dd>{{ formatDateTime(application.submitted_at) }}</dd>
                </div>
                <div v-if="application.decided_at">
                    <dt class="text-muted-foreground">Decided</dt>
                    <dd>{{ formatDateTime(application.decided_at) }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted-foreground">Statement</dt>
                    <dd class="whitespace-pre-line">
                        {{ application.statement }}
                    </dd>
                </div>
                <div v-if="application.rejection_reason" class="sm:col-span-2">
                    <dt class="text-muted-foreground">Rejection reason</dt>
                    <dd>{{ application.rejection_reason }}</dd>
                </div>
            </dl>
        </section>

        <aside class="space-y-4">
            <h2 class="text-base font-semibold">Audit trail</h2>
            <ol class="space-y-3 border-l pl-4 text-sm">
                <li v-for="entry in auditTrail" :key="entry.id">
                    <p>
                        <span class="font-medium capitalize">{{
                            entry.action
                        }}</span>
                        by {{ entry.user }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatDateTime(entry.at) }}
                    </p>
                    <p v-if="entry.reason" class="mt-1 text-muted-foreground">
                        “{{ entry.reason }}”
                    </p>
                </li>
            </ol>
        </aside>
    </div>
</template>
