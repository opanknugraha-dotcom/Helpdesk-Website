<template>
  <div class="kb-wrapper">
    <h2>Knowledge Base</h2>

    <!-- SEARCH -->
    <input
      v-model="search"
      @input="fetchData"
      placeholder="Search..."
    />

    <!-- FORM -->
    <form @submit.prevent="submit">
      <input
        v-model="form.title"
        placeholder="Title"
        required
      />

      <textarea
        v-model="form.description"
        placeholder="Description"
        required
      ></textarea>

      <input
        type="file"
        accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4"
        @change="handleFile"
      />

      <button type="submit">
        {{ editMode ? 'Update' : 'Upload' }}
      </button>
    </form>

    <!-- LIST -->
    <div class="card" v-for="item in list" :key="item.id">
      <h3>{{ item.title }}</h3>
      <p>{{ item.description }}</p>

      <a
        v-if="item.attachment"
        :href="baseFileUrl + item.attachment"
        target="_blank"
      >
        Download Lampiran
      </a>

      <br>

      <button @click="edit(item)">Edit</button>
      <button @click="remove(item.id)">Delete</button>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  data() {
    return {
      list: [],
      search: "",
      editMode: false,
      editId: null,
      baseFileUrl: "http://localhost:8000/storage/",
      form: {
        title: "",
        description: "",
        attachment: null
      }
    };
  },

  mounted() {
    this.fetchData();
  },

  methods: {
    fetchData() {
      axios.get("/api/knowledge", {
        params: { search: this.search }
      }).then(res => {
        this.list = res.data;
      });
    },

    handleFile(e) {
      this.form.attachment = e.target.files[0];
    },

    submit() {
      const fd = new FormData();
      fd.append("title", this.form.title);
      fd.append("description", this.form.description);

      if (this.form.attachment) {
        fd.append("attachment", this.form.attachment);
      }

      if (this.editMode) {
        axios.post(
          `/api/knowledge/${this.editId}?_method=PUT`,
          fd
        ).then(() => this.reset());
      } else {
        axios.post("/api/knowledge", fd)
          .then(() => this.reset());
      }
    },

    edit(item) {
      this.editMode = true;
      this.editId = item.id;
      this.form.title = item.title;
      this.form.description = item.description;
      this.form.attachment = null;
    },

    remove(id) {
      axios.delete(`/api/knowledge/${id}`)
        .then(() => this.fetchData());
    },

    reset() {
      this.editMode = false;
      this.editId = null;
      this.form = {
        title: "",
        description: "",
        attachment: null
      };
      this.fetchData();
    }
  }
};
</script>

<style>
.kb-wrapper {
  max-width: 700px;
  margin: auto;
}

.card {
  border: 1px solid #ddd;
  padding: 12px;
  margin: 10px 0;
}
</style>