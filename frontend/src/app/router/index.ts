import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore, type AuthUser } from '@/features/auth/stores/auth.store'
import { useUiStore } from '@/app/stores/ui.store'

const AuthLayout = () => import('@/app/layouts/AuthLayout.vue')
const LoginPage = () => import('@/features/auth/pages/LoginPage.vue')
const DashboardPage = () => import('@/features/dashboard/pages/DashboardPage.vue')

const UsersListPage = () => import('@/features/users/pages/UsersListPage.vue')
const UserFormPage = () => import('@/features/users/pages/UserFormPage.vue')

const CategoriesListPage = () => import('@/features/categories/pages/CategoriesListPage.vue')
const CategoryFormPage = () => import('@/features/categories/pages/CategoryFormPage.vue')

const ArticlesListPage = () => import('@/features/articles/pages/ArticlesListPage.vue')
const ArticleFormPage = () => import('@/features/articles/pages/ArticleFormPage.vue')

const ActivityLogsListPage = () => import('@/features/activity-logs/pages/ActivityLogsListPage.vue')

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
    requiresGuest?: boolean
    roles?: AuthUser['role'][]
  }
}

const routes: RouteRecordRaw[] = [
  { path: '/login', name: 'login', component: LoginPage, meta: { requiresGuest: true } },
  {
    path: '/',
    component: AuthLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'dashboard', component: DashboardPage },

      { path: 'users',             name: 'users.list',   component: UsersListPage,   meta: { roles: ['admin'] } },
      { path: 'users/new',         name: 'users.new',    component: UserFormPage,    meta: { roles: ['admin'] } },
      { path: 'users/:id/edit',    name: 'users.edit',   component: UserFormPage,    meta: { roles: ['admin'] }, props: true },

      { path: 'categories',            name: 'categories.list', component: CategoriesListPage, meta: { roles: ['admin'] } },
      { path: 'categories/new',        name: 'categories.new',  component: CategoryFormPage,   meta: { roles: ['admin'] } },
      { path: 'categories/:id/edit',   name: 'categories.edit', component: CategoryFormPage,   meta: { roles: ['admin'] }, props: true },

      { path: 'articles',              name: 'articles.list',   component: ArticlesListPage },
      { path: 'articles/new',          name: 'articles.new',    component: ArticleFormPage,    meta: { roles: ['admin', 'editor'] } },
      { path: 'articles/:id/edit',     name: 'articles.edit',   component: ArticleFormPage,    meta: { roles: ['admin', 'editor'] }, props: true },

      { path: 'activity-logs',         name: 'activity-logs.list', component: ActivityLogsListPage, meta: { roles: ['admin', 'editor'] } },
    ],
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', redirect: '/' },
]

export const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.requiresGuest && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }
  if (to.meta.roles && auth.role && !to.meta.roles.includes(auth.role)) {
    return { name: 'dashboard' }
  }
})

router.afterEach(() => {
  const ui = useUiStore()
  ui.closeMobileDrawer()
})
