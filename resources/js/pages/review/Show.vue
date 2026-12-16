<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import ReviewController from '@/actions/App/Http/Controllers/ReviewController';
import AlertError from '@/components/AlertError.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index, show } from '@/routes/review';

type ApplicationDetail = {
    id: number;
    organisation: string;
    category: string;
    company_reg_number: string;
    insurance_expires_at: string;
    statement: string;
    status: 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
    submitted_at: string;
    decided_at: string | null;
};

type AuditEntry = {
    id: number;
    action: 'submitted' | 'approved' | 'rejected';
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
            { title: 'Review queue', href: index() },
            {
                title: `${props.application.organisation} – ${props.application.category}`,
                href: show(props.application.id),
            },
        ],
    });
});

const decision = ref<'approved' | 'rejected' | ''>('');

/**
 * A decision refused because another operator got there first comes back with the
 * application no longer pending, so the form (and its inline errors) is hidden.
 * Show that error above the details instead.
 */
const page = usePage();
const lostDecisionError = computed(() =>
    props.application.status !== 'pending'
        ? page.props.errors.decision
        : undefined,
);

const statusVariant = {
    pending: 'secondary',
    approved: 'default',
    rejected: 'destructive',
} as const;

const formatDateTime = (date: string): string =>
    new Date(date).toLocaleString('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

const formatDate = (date: string): string =>
    new Date(date).toLocaleDateString('en-GB', { dateStyle: 'medium' });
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

            <AlertError
                v-if="lostDecisionError"
                title="Your decision was not saved."
                :errors="[lostDecisionError]"
            />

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

            <Form
                v-if="application.status === 'pending'"
                v-bind="ReviewController.decide.form(application.id)"
                class="space-y-4 rounded-md border p-4"
                v-slot="{ errors, processing }"
            >
                <h2 class="text-base font-semibold">Decision</h2>

                <fieldset class="flex gap-6 text-sm">
                    <legend class="sr-only">Decision</legend>
                    <label class="flex items-center gap-2">
                        <input
                            v-model="decision"
                            type="radio"
                            name="decision"
                            value="approved"
                            required
                        />
                        Approve
                    </label>
                    <label class="flex items-center gap-2">
                        <input
                            v-model="decision"
                            type="radio"
                            name="decision"
                            value="rejected"
                        />
                        Reject
                    </label>
                </fieldset>
                <InputError :message="errors.decision" />

                <div v-if="decision === 'rejected'" class="grid gap-2">
                    <Label for="reason">Reason for rejection</Label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="4"
                        maxlength="1000"
                        required
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                    />
                    <InputError :message="errors.reason" />
                </div>

                <Button
                    :disabled="processing || decision === ''"
                    :variant="
                        decision === 'rejected' ? 'destructive' : 'default'
                    "
                >
                    {{
                        decision === 'rejected'
                            ? 'Reject application'
                            : 'Approve application'
                    }}
                </Button>
            </Form>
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
