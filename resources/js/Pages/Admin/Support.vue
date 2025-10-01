<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link, usePage } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

const props = defineProps({
    users: Array,
    selectedUser: Object,
    messages: Array,
});

const form = useForm({
    message: '',
    file: null,
    to_user_id: props.selectedUser.id
});

const localMessages = ref([...props.messages]);
const authUser = usePage().props.auth.user;

const handleFileChange = (e) => {
    form.file = e.target.files[0];
};

const submit = () => {
    form.post(route('admin.support.send'), {
        preserveScroll: true,
        onSuccess: () => form.reset('message', 'file')
    });
};

onMounted(() => {
    // নিজের channel subscribe
    window.Echo.private(`chat.${authUser.id}`)
        .listen(".MessageSent", (e) => {
            localMessages.value.push(e.message);

            // scroll to bottom
            const container = document.querySelector("#messagesContainer");
            if (container) container.scrollTop = container.scrollHeight;
        });
});
</script>

<template>
    <Head title="Admin Support" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-2xl font-bold text-gray-800">Admin Support</h2>
        </template>

        <div class="py-6 px-4">
            <div class="flex gap-6 h-[80vh]">
                <!-- Left Sidebar: Users -->
                <div class="w-1/4 bg-white rounded-lg shadow overflow-y-auto p-4">
                    <h3 class="font-semibold text-lg mb-4">Users</h3>
                    <ul class="space-y-2">
                        <li v-for="user in users" :key="user.id">
                            <Link 
                                :href="route('admin.support', user.id)" 
                                class="block py-2 px-3 rounded-lg hover:bg-blue-50 transition"
                                :class="{'bg-blue-100 font-semibold': selectedUser.id === user.id}"
                            >
                                {{ user.name }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Right: Messages Board -->
                <div class="w-3/4 flex flex-col bg-white rounded-lg shadow overflow-hidden">
                    <!-- Header -->
                    <div class="bg-gray-100 p-4 border-b flex items-center gap-3">
                        <div class="h-10 w-10 bg-blue-500 text-white rounded-full flex items-center justify-center font-bold">
                            {{ selectedUser.name[0] }}
                        </div>
                        <h3 class="text-lg font-semibold">{{ selectedUser.name }}</h3>
                    </div>

                    <!-- Messages -->
                    <div id="messagesContainer" class="flex-1 p-4 overflow-y-auto space-y-3 bg-gray-50">
                        <div v-for="msg in localMessages" :key="msg.id" class="flex" :class="msg.from_user_id === authUser.id ? 'justify-end' : 'justify-start'">
                            <div class="max-w-xs px-4 py-2 rounded-lg shadow" 
                                :class="msg.from_user_id === authUser.id ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800'">
                                <div v-if="msg.message">{{ msg.message }}</div>
                                <div v-if="msg.file_path" class="mt-1">
                                    <a :href="`/storage/${msg.file_path}`" target="_blank" class="underline text-sm">📎 File</a>
                                </div>
                                <div class="text-xs mt-1 opacity-70">{{ msg.created_at }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Send Form -->
                    <form @submit.prevent="submit" class="flex items-center gap-2 p-4 border-t bg-gray-100">
                        <input v-model="form.message" type="text" placeholder="Type a message..." class="flex-1 border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-blue-500"/>
                        <label class="cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600 hover:text-blue-800 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 12v8m0-8H8m4 0h4" />
                            </svg>
                            <input type="file" @change="handleFileChange" class="hidden"/>
                        </label>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Send</button>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
