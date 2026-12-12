<template>
    <div class="temas-manager">
        <p class="mb-4 text-sm text-gray-600">
            Los temas ordenan las columnas en <a href="/temas" target="_blank" class="underline">la página Temas</a> y en la portada.
            Se asignan en cada revista (todas sus columnas lo heredan), columna o Cable a Tierra. Un tema sin columnas no se muestra.
        </p>

        <div v-if="mensaje" class="bg-green-200 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="status">
            {{ mensaje }}
        </div>

        <form @submit.prevent="guardar" class="mb-6 rounded-md border border-gray-200 bg-gray-50 p-4">
            <h3 class="mb-3 font-semibold text-gray-800">{{ editando ? 'Editar tema' : 'Nuevo tema' }}</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <label class="block text-sm font-medium text-gray-700">
                    Nombre
                    <input ref="nombre" v-model="form.nombre" type="text" required maxlength="60"
                        class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                    <span v-if="errors.nombre" class="mt-1 block text-red-600">{{ errors.nombre[0] }}</span>
                </label>
                <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
                    Descripción (una frase, se ve en el sitio)
                    <input v-model="form.descripcion" type="text" maxlength="255"
                        class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                    <span v-if="errors.descripcion" class="mt-1 block text-red-600">{{ errors.descripcion[0] }}</span>
                </label>
            </div>
            <div class="mt-3 flex gap-2">
                <button type="submit" :disabled="guardando"
                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 disabled:opacity-50">
                    {{ guardando ? 'Guardando...' : (editando ? 'Actualizar' : 'Agregar') }}
                </button>
                <button v-if="editando" type="button" @click="limpiar"
                    class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-white">Cancelar</button>
            </div>
        </form>

        <div v-if="loading" class="text-center py-8 text-gray-500">Cargando temas...</div>

        <ul v-else class="space-y-2">
            <li v-for="(tema, i) in temas" :key="tema.id"
                class="flex flex-wrap items-center gap-4 rounded-md border border-gray-200 bg-white p-4">
                <div class="flex flex-col">
                    <button @click="mover(i, -1)" :disabled="i === 0" :aria-label="`Subir ${tema.nombre}`"
                        class="px-2 text-gray-500 hover:text-gray-900 disabled:opacity-25">▲</button>
                    <button @click="mover(i, 1)" :disabled="i === temas.length - 1" :aria-label="`Bajar ${tema.nombre}`"
                        class="px-2 text-gray-500 hover:text-gray-900 disabled:opacity-25">▼</button>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-gray-800">{{ tema.nombre }}</p>
                    <p class="text-sm text-gray-600">{{ tema.descripcion || 'Sin descripción' }}</p>
                    <p class="text-xs text-gray-500">
                        {{ tema.columnas }} {{ tema.columnas === 1 ? 'columna' : 'columnas' }} ·
                        {{ tema.revistas_count }} {{ tema.revistas_count === 1 ? 'revista' : 'revistas' }}
                    </p>
                </div>
                <a v-if="tema.columnas" :href="`/tema/${tema.slug}`" target="_blank" class="text-sm text-gray-600 underline">Ver</a>
                <button @click="editar(tema)" class="text-sm text-blue-700 hover:underline">Editar</button>
                <button @click="eliminar(tema)" class="text-sm text-gray-400 hover:text-red-600">Eliminar</button>
            </li>
            <li v-if="temas.length === 0" class="text-gray-500">Todavía no hay temas.</li>
        </ul>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'TemasManager',

    data() {
        return {
            temas: [],
            form: { nombre: '', descripcion: '' },
            editando: null,
            errors: {},
            loading: true,
            guardando: false,
            mensaje: '',
        };
    },

    mounted() {
        this.cargar();
    },

    methods: {
        async cargar() {
            try {
                this.temas = (await axios.get('/api/temas')).data;
            } catch (error) {
                console.error('Error al cargar temas:', error);
                alert('No se pudieron cargar los temas.');
            } finally {
                this.loading = false;
            }
        },

        async guardar() {
            this.guardando = true;
            this.errors = {};
            try {
                const { data } = this.editando
                    ? await axios.put(`/api/temas/${this.editando}`, this.form)
                    : await axios.post('/api/temas', this.form);
                this.avisar(data.message);
                this.limpiar();
                await this.cargar();
            } catch (error) {
                this.errors = error.response?.data?.errors || {};
                if (!error.response?.data?.errors) alert('No se pudo guardar el tema.');
            } finally {
                this.guardando = false;
            }
        },

        editar(tema) {
            this.editando = tema.id;
            this.errors = {};
            this.form = { nombre: tema.nombre, descripcion: tema.descripcion || '' };
            this.$refs.nombre.focus();
        },

        limpiar() {
            this.editando = null;
            this.errors = {};
            this.form = { nombre: '', descripcion: '' };
        },

        async mover(i, paso) {
            const orden = [...this.temas];
            [orden[i], orden[i + paso]] = [orden[i + paso], orden[i]];
            this.temas = orden;
            try {
                await axios.post('/api/temas/ordenar', { ids: orden.map(t => t.id) });
            } catch (error) {
                alert('No se pudo guardar el orden.');
                this.cargar();
            }
        },

        async eliminar(tema) {
            if (!confirm(`¿Eliminar el tema «${tema.nombre}»? Sus columnas no se borran: quedan sin tema, y el enlace /tema/${tema.slug} deja de funcionar.`)) return;
            try {
                const { data } = await axios.delete(`/api/temas/${tema.id}`);
                if (this.editando === tema.id) this.limpiar();
                this.avisar(data.message);
                this.cargar();
            } catch (error) {
                alert('No se pudo eliminar el tema.');
            }
        },

        avisar(texto) {
            this.mensaje = texto;
            setTimeout(() => { this.mensaje = ''; }, 4000);
        },
    },
};
</script>
