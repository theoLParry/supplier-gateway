<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import {
    BookOpen,
    ClipboardCheck,
    FileText,
    FolderGit2,
    Store,
} from "@lucide/vue";
import { computed } from "vue";
import AppLogo from "@/components/AppLogo.vue";
import NavFooter from "@/components/NavFooter.vue";
import NavMain from "@/components/NavMain.vue";
import NavUser from "@/components/NavUser.vue";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { dashboard } from "@/routes";
import { index as myApplications } from "@/routes/applications";
import { index as directory } from "@/routes/directory";
import { index as reviewQueue } from "@/routes/review";
import type { NavItem, OrganisationType } from "@/types";

const page = usePage();

const navItemsByType: Record<OrganisationType, NavItem[]> = {
    supplier: [
        { title: "My applications", href: myApplications(), icon: FileText },
    ],
    operator: [
        { title: "Review queue", href: reviewQueue(), icon: ClipboardCheck },
    ],
    buyer: [{ title: "Supplier directory", href: directory(), icon: Store }],
};

const mainNavItems = computed<NavItem[]>(() => {
    const type = page.props.auth.organisationType;

    return type ? navItemsByType[type] : [];
});

const footerNavItems: NavItem[] = [
    {
        title: "Repository",
        href: "https://github.com/laravel/vue-starter-kit",
        icon: FolderGit2,
    },
    {
        title: "Documentation",
        href: "https://laravel.com/docs/starter-kits#vue",
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
