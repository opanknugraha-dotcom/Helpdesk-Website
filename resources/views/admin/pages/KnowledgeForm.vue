<template>
  <div class="wrapper">
    <h2>{{ editMode ? 'Edit Tutor' : 'Upload Tutor' }}</h2>

    <form @submit.prevent="submit">
      <input v-model="form.title" placeholder="Judul Tutor" required />

      <textarea v-model="form.description"
                placeholder="Deskripsi Tutor"
                required></textarea>

      <input type="file"
             accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4"
             @change="handleFile" />

      <button type="submit">
        {{ editMode ? 'Update' : 'Upload' }}
      </button>

      <router-link to="/knowledge">
        <button type="button">Kembali</button>
      </router-link>
    </form>
  </div>
</template>

<script>
import axios from "axios"

export default {
  data() {
    return {
      editMode: false,
      id: null,
      form: {
        title: "",
        description: "",
        attachment: null
      }
    }
  },

  mounted() {
    if (this.$route.params.id) {
      this.editMode = true
      this.id = this.$route.params.id
      this.loadData()
    }
  },

  methods: {
    loadData() {
      axios.get(`/api/knowledge/${this.id}`)
        .then(res => {
          this.form.title = res.data.title
          this.form.description = res.data.description
        })
    },

    handleFile(e) {
      this.form.attachment = e.target.files[0]
    },

    submit() {
      const fd = new FormData()
      fd.append("title", this.form.title)
      fd.append("description", this.form.description)

      if (this.form.attachment) {
        fd.append("attachment", this.form.attachment)
      }

      if (this.editMode) {
        axios.post(`/api/knowledge/${this.id}?_method=PUT`, fd)
          .then(() => this.$router.push('/knowledge'))
      } else {
        axios.post('/api/knowledge', fd)
          .then(() => this.$router.push('/knowledge'))
      }
    }
  }
}
</script>

<style>
.wrapper { max-width:700px; margin:auto }
form { display:flex; flex-direction:column; gap:12px }
</style>