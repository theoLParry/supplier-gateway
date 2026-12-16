<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import ApplicationController from '@/actions/App/Http/Controllers/ApplicationController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { create, index } from '@/routes/applications';

type Category = { id: number; name: string };

defineProps<{
    categories: Category[];
    earliestInsuranceExpiry: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My applications', href: index() },
            { title: 'Apply to a category', href: create() },
        ],
    },
});

const STATEMENT_LIMIT = 1000;

const companyRegNumber = ref('');
const statement = ref('');
</script>

<template>
    <Head title="Apply to a category" />

    <div class="max-w-2xl space-y-6 p-4">
        <Heading
            title="Apply to a category"
            description="Apply to join the dynamic purchasing system for one category."
        />

        <Form
            v-bind="ApplicationController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="category_id">Category</Label>
                <Select name="category_id" required>
                    <SelectTrigger id="category_id" class="w-full">
                        <SelectValue placeholder="Choose a category" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="category in categories"
                            :key="category.id"
                            :value="String(category.id)"
                        >
                            {{ category.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="errors.category_id" />
            </div>

            <div class="grid gap-2">
                <Label for="company_reg_number"
                    >Company registration number</Label
                >
                <Input
                    id="company_reg_number"
                    name="company_reg_number"
                    :model-value="companyRegNumber"
                    @update:model-value="
                        companyRegNumber = String($event).toUpperCase()
                    "
                    maxlength="8"
                    required
                    placeholder="e.g. AB123456"
                    class="font-mono uppercase"
                />
                <p class="text-xs text-muted-foreground">
                    8 letters or digits.
                </p>
                <InputError :message="errors.company_reg_number" />
            </div>

            <div class="grid gap-2">
                <Label for="insurance_expires_at">
                    Public liability insurance expiry date
                </Label>
                <Input
                    id="insurance_expires_at"
                    name="insurance_expires_at"
                    type="date"
                    :min="earliestInsuranceExpiry"
                    required
                />
                <p class="text-xs text-muted-foreground">
                    Must be at least 30 days from today.
                </p>
                <InputError :message="errors.insurance_expires_at" />
            </div>

            <div class="grid gap-2">
                <Label for="statement">Statement</Label>
                <textarea
                    id="statement"
                    name="statement"
                    v-model="statement"
                    :maxlength="STATEMENT_LIMIT"
                    rows="6"
                    required
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                />
                <p class="text-right text-xs text-muted-foreground">
                    {{ statement.length }} / {{ STATEMENT_LIMIT }}
                </p>
                <InputError :message="errors.statement" />
            </div>

            <Button :disabled="processing">Submit application</Button>
        </Form>
    </div>
</template>
