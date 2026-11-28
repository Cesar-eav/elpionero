<template>
    <div class="solicitudes-manager">
        <div class="mb-4">
            <p class="text-sm text-gray-600">
                Personas que llenaron «Quiero escribir». Contáctalas por WhatsApp o correo y, si corresponde,
                <strong>crea su cuenta</strong>: les llega un correo con el enlace para definir su contraseña y entrar a escribir.
            </p>
        </div>

        <!-- Filtro por estado -->
        <div class="mb-4 flex flex-wrap gap-2">
            <button
                v-for="opcion in filtros"
                :key="opcion.valor"
                @click="cambiarEstado(opcion.valor)"
                :class="[
                    'px-3 py-1.5 rounded-full text-sm font-medium border transition-colors',
                    estado === opcion.valor
                        ? 'bg-gray-900 text-white border-gray-900'
                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                ]"
            >
                {{ opcion.texto }}
                <span
                    v-if="opcion.valor === 'pendiente' && pendientes > 0"
                    class="ml-1 inline-flex items-center justify-center rounded-full bg-[#fc5648] text-white text-xs px-1.5 min-w-[1.25rem]"
                >{{ pendientes }}</span>
            </button>
        </div>

        <div v-if="mensaje" class="bg-green-200 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
            {{ mensaje }}
        </div>

        <div v-if="loading" class="text-center py-8 text-gray-500">Cargando solicitudes...</div>

        <ul v-else class="space-y-3">
            <li
                v-for="s in solicitudes"
                :key="s.id"
                :class="['rounded-md p-4 border', s.estado === 'pendiente' ? 'bg-amber-50 border-amber-200' : 'bg-gray-50 border-gray-200']"
            >
                <div class="flex flex-wrap justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-lg font-semibold text-gray-800">{{ s.nombre }}</span>
                            <span :class="['text-xs font-semibold px-2 py-0.5 rounded-full border', claseEstado(s.estado)]">{{ textoEstado(s.estado) }}</span>
                            <span v-if="s.columnista" class="text-xs text-gray-500">· columnista #{{ s.columnista.id }}</span>
                        </div>
                        <p class="text-sm text-gray-500">{{ fecha(s.created_at) }}</p>

                        <div class="mt-2 flex flex-wrap gap-4 text-sm">
                            <a v-if="s.whatsapp" :href="enlaceWhatsapp(s)" target="_blank" rel="noopener" class="text-green-700 hover:underline">
                                WhatsApp: {{ s.whatsapp }}
                            </a>
                            <a v-if="s.correo" :href="`mailto:${s.correo}`" class="text-blue-700 hover:underline">{{ s.correo }}</a>
                            <button v-if="!s.correo" @click="agregarCorreo(s)" class="text-gray-600 underline">Agregar correo</button>
                        </div>

                        <p v-if="s.tema_propuesto" class="mt-2 text-sm"><strong>Quiere escribir sobre:</strong> {{ s.tema_propuesto }}</p>
                        <p v-if="s.sobre_mi" class="mt-1 text-sm text-gray-700 whitespace-pre-line">{{ s.sobre_mi }}</p>
                    </div>

                    <div class="flex flex-col items-end gap-2">
                        <button
                            v-if="s.estado !== 'aceptada' && s.estado !== 'descartada'"
                            @click="invitar(s)"
                            :disabled="!s.correo || trabajando === s.id"
                            :title="s.correo ? '' : 'Agrega un correo para poder invitar'"
                            class="bg-[#fc5648] hover:bg-[#d94439] text-white font-bold py-1.5 px-3 rounded text-sm disabled:opacity-50"
                        >
                            {{ trabajando === s.id ? 'Enviando…' : 'Crear cuenta e invitar' }}
                        </button>
                        <button
                            v-if="s.estado === 'aceptada' && s.columnista"
                            @click="invitar(s)"
                            :disabled="trabajando === s.id"
                            class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 py-1 px-2 rounded text-sm"
                        >
                            Reenviar acceso
                        </button>
                        <select
                            :value="s.estado"
                            @change="cambiar(s, { estado: $event.target.value })"
                            class="text-sm border border-gray-300 rounded px-2 py-1"
                        >
                            <option v-for="e in estados" :key="e" :value="e">{{ textoEstado(e) }}</option>
                        </select>
                        <button @click="eliminar(s)" class="text-xs text-gray-400 hover:text-red-600">Eliminar</button>
                    </div>
                </div>
            </li>
            <li v-if="solicitudes.length === 0" class="text-gray-500">No hay solicitudes con este filtro.</li>
        </ul>

        <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center gap-2">
            <button
                v-for="page in pagination.last_page"
                :key="page"
                @click="cargar(page)"
                :class="['px-4 py-2 border rounded', page === pagination.current_page ? 'bg-blue-500 text-white border-blue-500' : 'bg-white text-gray-700 hover:bg-gray-50']"
            >
                {{ page }}
            </button>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'SolicitudesManager',

    data() {
        return {
            solicitudes: [],
            loading: false,
            estado: '',
            pendientes: 0,
            trabajando: null,
            mensaje: '',
            estados: ['pendiente', 'contactada', 'aceptada', 'descartada'],
            filtros: [
                { valor: '', texto: 'Todas' },
                { valor: 'pendiente', texto: 'Pendientes' },
                { valor: 'contactada', texto: 'Contactadas' },
                { valor: 'aceptada', texto: 'Con cuenta' },
                { valor: 'descartada', texto: 'Descartadas' }
            ],
            pagination: { current_page: 1, last_page: 1 }
        };
    },

    mounted() {
        this.cargar();
    },

    methods: {
        async cargar(page = 1) {
            this.loading = true;
            try {
                const { data } = await axios.get('/api/solicitudes-columnista', {
                    params: { page, estado: this.estado || undefined }
                });
                this.solicitudes = data.data;
                this.pendientes = data.pendientes ?? 0;
                this.pagination = { current_page: data.current_page, last_page: data.last_page };
            } catch (error) {
                console.error('Error al cargar solicitudes:', error);
                this.avisar('No se pudieron cargar las solicitudes');
            } finally {
                this.loading = false;
            }
        },

        cambiarEstado(valor) {
            this.estado = valor;
            this.cargar(1);
        },

        async cambiar(solicitud, datos) {
            try {
                await axios.put(`/api/solicitudes-columnista/${solicitud.id}`, datos);
                this.cargar(this.pagination.current_page);
            } catch (error) {
                const errores = error.response?.data?.errors;
                alert(errores ? Object.values(errores)[0][0] : 'No se pudo actualizar la solicitud.');
            }
        },

        agregarCorreo(solicitud) {
            const correo = prompt(`Correo de ${solicitud.nombre}:`);
            if (correo) this.cambiar(solicitud, { correo: correo.trim() });
        },

        async invitar(solicitud) {
            if (!confirm(`Se creará la cuenta de ${solicitud.nombre} y le llegará el acceso a ${solicitud.correo}. ¿Continuar?`)) return;

            this.trabajando = solicitud.id;
            try {
                const { data } = await axios.post(`/api/solicitudes-columnista/${solicitud.id}/invitar`);
                this.avisar(data.message);
                this.cargar(this.pagination.current_page);
            } catch (error) {
                const errores = error.response?.data?.errors;
                alert(errores ? Object.values(errores)[0][0] : 'No se pudo enviar la invitación.');
            } finally {
                this.trabajando = null;
            }
        },

        async eliminar(solicitud) {
            if (!confirm(`¿Eliminar la solicitud de ${solicitud.nombre}?`)) return;
            await axios.delete(`/api/solicitudes-columnista/${solicitud.id}`);
            this.cargar(this.pagination.current_page);
        },

        enlaceWhatsapp(solicitud) {
            let numero = solicitud.whatsapp.replace(/\D/g, '');
            if (numero.length === 9 && numero.startsWith('9')) numero = '56' + numero; // celular chileno sin código
            const texto = `Hola ${solicitud.nombre.split(' ')[0]}, te escribimos de El Pionero de Valparaíso por tu interés en escribir con nosotros.`;
            return `https://wa.me/${numero}?text=${encodeURIComponent(texto)}`;
        },

        textoEstado(estado) {
            return { pendiente: 'Pendiente', contactada: 'Contactada', aceptada: 'Con cuenta', descartada: 'Descartada' }[estado] || estado;
        },

        claseEstado(estado) {
            return {
                pendiente: 'bg-amber-100 text-amber-800 border-amber-300',
                contactada: 'bg-blue-50 text-blue-800 border-blue-300',
                aceptada: 'bg-green-50 text-green-800 border-green-300',
                descartada: 'bg-gray-100 text-gray-600 border-gray-300'
            }[estado] || 'bg-gray-100 text-gray-700 border-gray-300';
        },

        fecha(valor) {
            return new Date(valor).toLocaleDateString('es-CL', { day: 'numeric', month: 'long', year: 'numeric' });
        },

        avisar(texto) {
            this.mensaje = texto;
            setTimeout(() => { this.mensaje = ''; }, 4000);
        }
    }
};
</script>
