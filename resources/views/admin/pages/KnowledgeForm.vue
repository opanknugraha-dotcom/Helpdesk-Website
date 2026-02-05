<template>
  <div class="wrapper">
    <h2>{{ editMode ? 'Edit Tutor' : 'Upload Tutor' }}</h2>

    <form @submit.prevent="submit">

      <!-- Judul -->
      <input
        v-model="form.title"
        placeholder="Judul Tutor"
        required
      />

      <!-- Deskripsi -->
      <textarea
        v-model="form.description"
        placeholder="Deskripsi Tutor"
        required
      ></textarea>

      <!-- File -->
      <input
        type="file"
        accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4"
        @change="handleFile"
      />

      <!-- Tombol -->
      <div class="btn-row">
        <button
          type="submit"
          class="btn-primary"
          :disabled="loading"
        >
          {{ loading ? 'Menyimpan...' : (editMode ? 'Update' : 'Upload') }}
        </button>

        <router-link :to="{ name: 'admin.knowledge.list' }">
          <button type="button" class="btn-secondary">
            Kembali
          </button>
        </router-link>
      </div>

    </form>
  </div>
</template>

<script>
import axios from "@/lib/axios"

export default {
  name: "KnowledgeForm",

  data() {
    return {
      editMode: false,
      id: null,
      loading: false,

      form: {
        title: "",
        description: "",
        attachment: null
      }
    }
  },

  mounted() {
    console.log("FORM PAGE LOAD")

    const id = this.$route.params.id
    if (id) {
      this.editMode = true
      this.id = id
      this.loadData()
    }
  },

  methods: {

    // =========================
    // LOAD DATA EDIT
    // =========================
    loadData() {
      console.log("LOAD DATA", this.id)

      axios.get(`/api/knowledge/${this.id}`)
        .then(res => {
          console.log("DATA:", res.data)

          this.form.title = res.data.title
          this.form.description = res.data.description
        })
        .catch(err => {
          console.error("LOAD ERROR:", err.response || err)
          alert("Gagal load data")
        })
    },

    // =========================
    // HANDLE FILE
    // =========================
    handleFile(e) {
      const file = e.target.files[0]
      console.log("FILE:", file)

      if (!file) return
      this.form.attachment = file
    },

    // =========================
    // SUBMIT
    // =========================
    async submit() {

      if (this.loading) return
      this.loading = true

      console.log("SUBMIT CLICKED")

      const fd = new FormData()
      fd.append("title", this.form.title)
      fd.append("description", this.form.description)

      if (this.form.attachment) {
        fd.append("attachment", this.form.attachment)
      }

      // DEBUG isi formdata
      for (let pair of fd.entries()) {
        console.log("FD:", pair[0], pair[1])
      }

      try {

        const token = localStorage.getItem("token")

        const config = {
          headers: {
            "Content-Type": "multipart/form-data",
            Authorization: token ? `Bearer ${token}` : undefined
          }
        }

        const url = this.editMode
          ? `/api/knowledge/${this.id}?_method=PUT`
          : `/api/knowledge`

        console.log("POST URL:", url)

        const res = await axios.post(url, fd, config)

        console.log("SUCCESS:", res.data)

        alert(this.editMode ? "Update berhasil" : "Upload berhasil")

        this.$router.push({ name: 'admin.knowledge.list' })

      } catch (err) {

        console.error("FULL ERROR:", err)
        console.error("RESPONSE:", err.response)

        if (err.response) {
          alert("Server error: " + err.response.status)
        } else {
          alert("Request gagal (network / auth)")
        }

      } finally {
        this.loading = false
      }
    }

  }
}
</script>

<style>
.wrapper {
  max-width: 700px;
  margin: auto;
}

form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

input, textarea {
  border: 1px solid #ccc;
  padding: 10px;
  border-radius: 6px;
}

textarea {
  min-height: 120px;
}

.btn-row {
  display: flex;
  gap: 10px;
  margin-top: 10px;
}

.btn-primary {
  background: #2d6cdf;
  color: white;
  padding: 10px;
  border-radius: 6px;
  border: none;
  cursor: pointer;
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-secondary {
  background: #777;
  color: white;
  padding: 10px;
  border-radius: 6px;
  border: none;
  cursor: pointer;
}
</style>