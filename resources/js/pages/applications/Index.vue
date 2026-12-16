<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import Heading from "@/components/Heading.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { create, index } from "@/routes/applications";

type ApplicationRow = {
    id: number;
    category: string;
    status: "pending" | "approved" | "rejected";
    rejection_reason: string | null;
    submitted_at: string;
    decided_at: string | null;
};

defineProps<{
    applications: ApplicationRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: "My applications", href: index() }],
    },
});

const statusVariant = {
    pending: "secondary",
    approved: "default",
    rejected: "destructive",
} as const;

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleDateString("en-GB") : "—";
</script>

<template>
    <Head title="My applications" />

    <div class="space-y-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="My applications"
                description="Your organisation's applications to join each category."
            />
            <Button as-child>
                <Link :href="create()">Apply to a category</Link>
            </Button>
        </div>

        <p
            v-if="applications.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            Your organisation hasn't applied to any categories yet.
        </p>

        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Category</th>
                        <th class="px-4 py-2 font-medium">Submitted</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                        <th class="px-4 py-2 font-medium">Decided</th>
                        <th class="px-4 py-2 font-medium">Rejection reason</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="application in applications"
                        :key="application.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2 font-medium">
                            {{ application.category }}
                        </td>
                        <td class="px-4 py-2">
                            {{ formatDate(application.submitted_at) }}
                        </td>
                        <td class="px-4 py-2">
                            <Badge
                                :variant="statusVariant[application.status]"
                                class="capitalize"
                            >
                                {{ application.status }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2">
                            {{ formatDate(application.decided_at) }}
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ application.rejection_reason ?? "—" }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
