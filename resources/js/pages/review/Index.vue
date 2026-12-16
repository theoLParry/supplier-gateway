<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/review';

type QueueRow = {
    id: number;
    organisation: string;
    category: string;
    submitted_at: string;
};

defineProps<{
    applications: QueueRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Review queue', href: index() }],
    },
});

const formatDate = (date: string): string =>
    new Date(date).toLocaleString('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
</script>

<template>
    <Head title="Review queue" />

    <div class="space-y-6 p-4">
        <Heading
            title="Review queue"
            description="Pending applications, oldest first."
        />

        <p
            v-if="applications.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            There are no applications waiting for review.
        </p>

        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Supplier</th>
                        <th class="px-4 py-2 font-medium">Category</th>
                        <th class="px-4 py-2 font-medium">Submitted</th>
                        <th class="px-4 py-2">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="application in applications"
                        :key="application.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2 font-medium">
                            {{ application.organisation }}
                        </td>
                        <td class="px-4 py-2">{{ application.category }}</td>
                        <td class="px-4 py-2">
                            {{ formatDate(application.submitted_at) }}
                        </td>
                        <td class="px-4 py-2 text-right">
                            <Button variant="outline" size="sm" as-child>
                                <Link :href="show(application.id)">Review</Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
