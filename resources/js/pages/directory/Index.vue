<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed, watchEffect } from 'vue';
import AlertError from '@/components/AlertError.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/directory';

type Category = { id: number; name: string };

type Supplier = {
    application_id: number;
    name: string;
    company_reg_number: string;
    insurance_expires_at: string;
    approved_at: string | null;
};

const props = defineProps<{
    categories: Category[];
    selectedCategory: Category | null;
    suppliers: Supplier[];
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Supplier directory', href: index() },
            ...(props.selectedCategory
                ? [
                      {
                          title: props.selectedCategory.name,
                          href: index({
                              query: { category: props.selectedCategory.id },
                          }),
                      },
                  ]
                : []),
        ],
    });
});

const page = usePage();
const categoryError = computed(() => page.props.errors.category);

const formatDate = (date: string | null): string =>
    date
        ? new Date(date).toLocaleDateString('en-GB', { dateStyle: 'medium' })
        : '—';
</script>

<template>
    <Head
        :title="
            selectedCategory
                ? `${selectedCategory.name} suppliers`
                : 'Supplier directory'
        "
    />

    <div class="space-y-6 p-4">
        <template v-if="!selectedCategory">
            <Heading
                title="Supplier directory"
                description="Choose a category to see its approved suppliers."
            />

            <AlertError
                v-if="categoryError"
                title="That category could not be found."
                :errors="[categoryError]"
            />

            <div class="grid gap-4 sm:grid-cols-3">
                <Button
                    v-for="category in categories"
                    :key="category.id"
                    variant="outline"
                    class="h-20 text-base"
                    as-child
                >
                    <Link :href="index({ query: { category: category.id } })">
                        {{ category.name }}
                    </Link>
                </Button>
            </div>
        </template>

        <template v-else>
            <div class="flex items-start justify-between gap-4">
                <Heading
                    :title="`${selectedCategory.name} suppliers`"
                    description="Approved suppliers with valid public liability insurance."
                />
                <Button variant="outline" as-child>
                    <Link :href="index()">Choose a different category</Link>
                </Button>
            </div>

            <p
                v-if="suppliers.length === 0"
                class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                No approved suppliers in {{ selectedCategory.name }} yet.
            </p>

            <div v-else class="overflow-x-auto rounded-md border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2 font-medium">Supplier</th>
                            <th class="px-4 py-2 font-medium">
                                Company registration
                            </th>
                            <th class="px-4 py-2 font-medium">
                                Insurance valid until
                            </th>
                            <th class="px-4 py-2 font-medium">Approved</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="supplier in suppliers"
                            :key="supplier.application_id"
                            class="border-t"
                        >
                            <td class="px-4 py-2 font-medium">
                                {{ supplier.name }}
                            </td>
                            <td class="px-4 py-2 font-mono">
                                {{ supplier.company_reg_number }}
                            </td>
                            <td class="px-4 py-2">
                                {{ formatDate(supplier.insurance_expires_at) }}
                            </td>
                            <td class="px-4 py-2">
                                {{ formatDate(supplier.approved_at) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
