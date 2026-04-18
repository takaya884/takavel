<script setup lang="ts">
import {
  Dialog,
  DialogPanel,
  TransitionChild,
  TransitionRoot,
} from '@headlessui/vue'
import { XMarkIcon } from '@heroicons/vue/24/outline'
import { useUiStore } from '../stores/ui.store'
import SidebarNav from './SidebarNav.vue'

const ui = useUiStore()
</script>

<template>
  <!-- Desktop sidebar (md 以上で表示) -->
  <aside
    id="app-sidebar"
    class="sticky top-14 hidden h-[calc(100vh-3.5rem)] shrink-0 overflow-y-auto border-r border-slate-200 bg-white transition-[width] duration-200 ease-out md:block"
    :class="ui.sidebarCollapsed ? 'w-16' : 'w-64'"
  >
    <SidebarNav :collapsed="ui.sidebarCollapsed" />
  </aside>

  <!-- Mobile drawer (md 未満で使用 / Headless UI Dialog が focus-trap / Esc / backdrop click を担当) -->
  <TransitionRoot as="template" :show="ui.mobileDrawerOpen">
    <Dialog as="div" class="relative z-40 md:hidden" @close="ui.closeMobileDrawer">
      <TransitionChild
        as="template"
        enter="transition-opacity ease-linear duration-200"
        enter-from="opacity-0"
        enter-to="opacity-100"
        leave="transition-opacity ease-linear duration-200"
        leave-from="opacity-100"
        leave-to="opacity-0"
      >
        <div class="fixed inset-0 bg-slate-900/50" aria-hidden="true" />
      </TransitionChild>

      <div class="fixed inset-0 flex">
        <TransitionChild
          as="template"
          enter="transition ease-out duration-200"
          enter-from="-translate-x-full"
          enter-to="translate-x-0"
          leave="transition ease-in duration-150"
          leave-from="translate-x-0"
          leave-to="-translate-x-full"
        >
          <DialogPanel class="relative flex w-64 max-w-[85vw] flex-col bg-white shadow-xl">
            <div class="flex h-14 items-center justify-between border-b border-slate-200 px-4">
              <span class="text-lg font-bold text-brand-700">takavel</span>
              <button
                type="button"
                class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100"
                aria-label="メニューを閉じる"
                @click="ui.closeMobileDrawer"
              >
                <XMarkIcon class="h-5 w-5" />
              </button>
            </div>
            <div class="flex-1 overflow-y-auto">
              <SidebarNav @navigate="ui.closeMobileDrawer" />
            </div>
          </DialogPanel>
        </TransitionChild>
      </div>
    </Dialog>
  </TransitionRoot>
</template>
