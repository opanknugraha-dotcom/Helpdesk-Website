<template>
  <div class="staff-container">
    <div class="header-section">
      <h2>Data Staff Admin</h2>
      <div class="header-actions">
        <input 
          v-model="search" 
          @input="getStaffData" 
          type="text" 
          placeholder="Cari staff..." 
          class="search-input"
        >
        <button @click="openModal()" class="btn btn-add">+ Tambah Staff</button>
      </div>
    </div>

    <div v-if="staffList.length > 0" class="staff-count">
      Terdeteksi {{ staffList.length }} Staff Admin
    </div>

    <div v-if="showModal" class="modal-overlay">
      <div class="modal-content">
        <h3>{{ isEdit ? 'Edit Staff' : 'Tambah Staff Baru' }}</h3>
        <form @submit.prevent="saveStaff">
          <div class="form-group">
            <label>Nama</label>
            <input v-model="form.name" type="text" required placeholder="Nama lengkap">
          </div>
          
          <div class="form-group">
            <label>Email</label>
            <input v-model="form.email" type="email" required placeholder="email@contoh.com">
          </div>
          
          <div class="form-group">
            <label>No. Telepon</label>
            <input v-model="form.phone_number" type="text" placeholder="0812...">
          </div>

          <div class="form-group">
            <label>Avatar (Foto)</label>
            <div class="preview-wrapper">
              <img 
                :src="imagePreview || (form.avatar ? `http://127.0.0.1:8000/storage/${form.avatar}` : 'https://ui-avatars.com/api/?name=No+Image')" 
                class="preview-img-large"
              >
              <div class="file-input-wrapper">
                <input type="file" @change="handleFileUpload" accept="image/*">
                <small v-if="isEdit" class="help-text">*Biarkan kosong jika tidak ingin ganti foto</small>
              </div>
            </div>
          </div>

          <div v-if="!isEdit" class="form-group">
            <label>Password</label>
            <input v-model="form.password" type="password" required placeholder="Min. 6 karakter">
          </div>
          
          <div class="modal-actions">
            <button type="button" @click="closeModal" class="btn btn-cancel">Batal</button>
            <button type="submit" class="btn btn-save" :disabled="loading">
              {{ loading ? 'Memproses...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <table class="staff-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Avatar</th>
          <th>Nama</th>
          <th>Email</th>
          <th>No. Telepon</th>
          <th>Dibuat Oleh</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(staff, index) in staffList" :key="staff.id || index">
          <td>{{ staff.id }}</td>
          <td>
            <img 
              :src="staff.avatar ? `http://127.0.0.1:8000/storage/${staff.avatar}` : `https://ui-avatars.com/api/?name=${staff.name}&background=random`" 
              class="avatar-img"
              alt="Avatar"
            >
          </td>
          <td class="text-bold">{{ staff.name }}</td>
          <td class="text-dark">{{ staff.email }}</td>
          <td>{{ staff.phone_number || '-' }}</td>
          <td>
            <span class="creator-badge">
              {{ staff.creator ? staff.creator.name : 'System' }}
            </span>
          </td>
          <td>
            <button @click="openModal(staff)" class="btn btn-edit">Edit</button>
            <button @click="confirmDelete(staff.id)" class="btn btn-delete">Hapus</button>
          </td>
        </tr>
        
        <tr v-if="staffList.length === 0">
          <td colspan="7" class="empty-state"> Data tidak ditemukan di sistem.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script>
import axios from "@/plugins/axios"
import Swal from 'sweetalert2'

export default {
  data() {
    return {
      staffList: [],
      search: '',
      showModal: false,
      isEdit: false,
      selectedFile: null,
      imagePreview: null,
      loading: false,
      form: {
        id: null,
        name: '',
        email: '',
        phone_number: '',
        password: '',
        avatar: null,
        role: 'admin'
      }
    };
  },
  mounted() {
    this.getStaffData();
  },
  methods: {
    async getStaffData() {
      try {
        const response = await axios.get('/staff', {
          params: { search: this.search }
        });
        this.staffList = Array.isArray(response.data) ? response.data : (response.data.data || []);
      } catch (error) {
        console.error("Error fetching data:", error);
        this.staffList = [];
      }
    },
    handleFileUpload(event) {
      const file = event.target.files[0];
      if (file) {
        this.selectedFile = file;
        this.imagePreview = URL.createObjectURL(file);
      }
    },
    openModal(staff = null) {
      this.showModal = true;
      this.selectedFile = null;
      this.imagePreview = null;
      
      if (staff) {
        this.isEdit = true;
        this.form = { 
          id: staff.id, 
          name: staff.name, 
          email: staff.email, 
          phone_number: staff.phone_number || '', 
          avatar: staff.avatar,
          password: '', // Reset password saat edit (tidak akan dikirim)
          role: 'admin' 
        };
      } else {
        this.isEdit = false;
        this.form = { id: null, name: '', email: '', phone_number: '', password: '', avatar: null, role: 'admin' };
      }
    },
    closeModal() {
      this.showModal = false;
    },
    async saveStaff() {
      this.loading = true;
      try {
        const data = new FormData();
        data.append('name', this.form.name);
        data.append('email', this.form.email);
        data.append('phone_number', this.form.phone_number || '');
        data.append('role', 'admin');
        
        // Hanya kirim password jika mode TAMBAH (isEdit = false)
        if (!this.isEdit) {
          data.append('password', this.form.password);
        }
        
        if (this.selectedFile) data.append('avatar', this.selectedFile);

        const config = { headers: { 'Content-Type': 'multipart/form-data' } };

        if (this.isEdit) {
          // Laravel biasanya membutuhkan spoofing method PUT jika menggunakan FormData via POST
          // data.append('_method', 'PUT'); 
          await axios.post(`/staff/${this.form.id}`, data, config);
        } else {
          await axios.post('/staff', data, config);
        }

        Swal.fire({
          icon: 'success',
          title: 'Berhasil!',
          text: 'Data telah disimpan.',
          timer: 1500,
          showConfirmButton: false
        });

        this.closeModal();
        this.getStaffData();
      } catch (error) {
        const errorMsg = error.response?.data?.message || "Terjadi kesalahan sistem.";
        Swal.fire({
          icon: 'error',
          title: 'Gagal Menyimpan',
          text: errorMsg
        });
      } finally {
        this.loading = false;
      }
    },
    confirmDelete(id) {
      Swal.fire({
        title: 'Hapus data?',
        text: "Data tidak bisa dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        confirmButtonText: 'Ya, Hapus!'
      }).then(async (result) => {
        if (result.isConfirmed) {
          try {
            await axios.delete(`/staff/${id}`);
            this.getStaffData();
            Swal.fire('Terhapus!', 'Staff berhasil dihapus.', 'success');
          } catch (error) {
            Swal.fire('Gagal!', 'Gagal menghapus data.', 'error');
          }
        }
      });
    }
  }
};
</script>

<style scoped>
/* Style tetap sama seperti sebelumnya */
.staff-container { padding: 20px; font-family: 'Segoe UI', sans-serif; }
.header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.header-actions { display: flex; gap: 10px; }
.search-input { padding: 8px 12px; border: 1px solid #ccc; border-radius: 6px; width: 250px; }
.staff-count { font-size: 11px; color: #666; margin-bottom: 10px; }

.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: flex; justify-content: center; align-items: center; z-index: 1000; }
.modal-content { background: white; padding: 30px; border-radius: 12px; width: 480px; max-height: 90vh; overflow-y: auto; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
.form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }

.preview-wrapper { display: flex; align-items: center; gap: 15px; background: #f9f9f9; padding: 10px; border-radius: 8px; border: 1px dashed #ccc; }
.preview-img-large { width: 80px; height: 80px; border-radius: 8px; object-fit: cover; background: #eee; }
.file-input-wrapper { flex: 1; }
.help-text { display: block; font-size: 11px; color: #e67e22; margin-top: 5px; }

.modal-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 25px; }
.btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.3s; }
.btn-add { background: #2ecc71; color: white; }
.btn-save { background: #3498db; color: white; }
.btn-cancel { background: #95a5a6; color: white; }
.btn-edit { background: #f1c40f; color: #2c3e50; margin-right: 5px; }
.btn-delete { background: #e74c3c; color: white; }

.staff-table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
.staff-table th, .staff-table td { padding: 15px; border-bottom: 1px solid #f0f0f0; text-align: left; }
.avatar-img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 1px solid #eee; }
.text-bold { font-weight: 600; color: #2c3e50; }
.text-dark { color: #555; }
.empty-state { text-align: center; padding: 40px !important; color: #999; }

.creator-badge {
  background: #ebf5ff;
  color: #007bff;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  border: 1px solid #cce5ff;
}
</style>