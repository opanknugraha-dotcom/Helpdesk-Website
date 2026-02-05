<template>
  <div class="wrapper">
    <h2>Knowledge Base</h2>

    <!-- TOPBAR -->
    <div class="topbar">
      <input
        v-model="search"
        @input="fetchData"
        placeholder="Search tutor..."
      />

      <router-link :to="{ name: 'admin.knowledge.create' }">
        <button class="btn-primary">Upload Tutor</button>
      </router-link>
    </div>

    <!-- LIST -->
    <div class="card" v-for="item in list" :key="item.id">
      <h3>{{ item.title }}</h3>
      <p>{{ item.description }}</p>

      <a
        v-if="item.attachment"
        :href="fileUrl + item.attachment"
        target="_blank"
      >
        Lihat Lampiran
      </a>

      <div class="action">
        <router-link
          :to="{ name: 'admin.knowledge.edit', params: { id: item.id } }"
        >
          <button>Edit</button>
        </router-link>

        <button @click="remove(item.id)" class="btn-danger">
          Delete
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios"

export default {
  data() {
    return {
      list: [],
      search: "",
      fileUrl: "http://localhost:8000/storage/"
    }
  },

  mounted() {
    this.fetchData()
  },

  methods: {
    fetchData() {
      axios.get("/api/knowledge", {
        params: { search: this.search }
      }).then(res => this.list = res.data)
    },

    remove(id) {
      if (!confirm("Hapus tutor ini?")) return

      axios.delete(`/api/knowledge/${id}`)
        .then(() => this.fetchData())
    }
  }
}
</script>

<style>
.wrapper { max-width: 800px; margin:auto }
.topbar { display:flex; gap:10px; margin-bottom:20px }
.card { border:1px solid #ddd; padding:15px; margin:10px 0 }
.action { margin-top:10px; display:flex; gap:10px }

.btn-primary { background:#2d6cdf; color:white }
.btn-danger { background:#d33; color:white }
</style>