import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

class ProfilePage extends StatefulWidget {
  const ProfilePage({super.key});

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _usernameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _imagePicker = ImagePicker();
  bool _loading = true;
  bool _saving = false;
  bool _removeAvatar = false;
  String? _error;
  String? _avatarUrl;
  XFile? _selectedAvatar;

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  @override
  void dispose() {
    _nameController.dispose();
    _usernameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    super.dispose();
  }

  Future<void> _loadProfile() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final response = await ApiClient.get('/user');
      final user = response['data'];
      if (user is! Map<String, dynamic>) {
        throw const FormatException('Data profil dari API tidak valid.');
      }
      if (!mounted) return;
      setState(() {
        _nameController.text = user['name']?.toString() ?? '';
        _usernameController.text = user['username']?.toString() ?? '';
        _emailController.text = user['email']?.toString() ?? '';
        _phoneController.text = user['phone']?.toString() ?? '';
        _avatarUrl = user['avatar_url']?.toString();
        _removeAvatar = false;
        _selectedAvatar = null;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.toString();
        _loading = false;
      });
    }
  }

  Future<void> _pickAvatar() async {
    try {
      final image = await _imagePicker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
        maxWidth: 1600,
      );
      if (image == null || !mounted) return;
      setState(() {
        _selectedAvatar = image;
        _removeAvatar = false;
      });
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Foto tidak dapat dipilih: $error')),
      );
    }
  }

  void _removeSelectedAvatar() {
    setState(() {
      _selectedAvatar = null;
      _removeAvatar = _avatarUrl != null && _avatarUrl!.isNotEmpty;
    });
  }

  Future<void> _saveProfile() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _saving = true);
    try {
      await ApiClient.updateProfile(
        name: _nameController.text.trim(),
        email: _emailController.text.trim().toLowerCase(),
        phone: _phoneController.text.trim(),
        avatarPath: _selectedAvatar?.path,
        removeAvatar: _removeAvatar,
      );
      if (!mounted) return;
      Navigator.of(context).pop(true);
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.toString()), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Widget _buildAvatar() {
    final selectedAvatar = _selectedAvatar;
    if (selectedAvatar != null) {
      return Image.file(
        File(selectedAvatar.path),
        width: 104,
        height: 104,
        fit: BoxFit.cover,
      );
    }
    if (!_removeAvatar && _avatarUrl != null && _avatarUrl!.isNotEmpty) {
      return Image.network(
        _avatarUrl!,
        width: 104,
        height: 104,
        fit: BoxFit.cover,
        errorBuilder: (_, _, _) => const Icon(
          Icons.person_rounded,
          size: 52,
          color: Color(0xFF6245D5),
        ),
      );
    }
    return const Icon(Icons.person_rounded, size: 52, color: Color(0xFF6245D5));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.transparent,
      appBar: AppBar(
        title: const Text('Profil Saya'),
        backgroundColor: brandCardSurface,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(_error!, textAlign: TextAlign.center),
                    const SizedBox(height: 12),
                    OutlinedButton(
                      onPressed: _loadProfile,
                      child: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            )
          : Form(
              key: _formKey,
              child: ListView(
                padding: const EdgeInsets.all(20),
                children: [
                  Center(
                    child: Column(
                      children: [
                        ClipOval(
                          child: Container(
                            width: 104,
                            height: 104,
                            color: const Color(0xFFEDE9FE),
                            child: _buildAvatar(),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Wrap(
                          spacing: 8,
                          children: [
                            OutlinedButton.icon(
                              onPressed: _saving ? null : _pickAvatar,
                              icon: const Icon(Icons.photo_library_outlined),
                              label: const Text('Pilih Foto'),
                            ),
                            if (_selectedAvatar != null ||
                                (_avatarUrl != null &&
                                    _avatarUrl!.isNotEmpty &&
                                    !_removeAvatar))
                              TextButton(
                                onPressed: _saving
                                    ? null
                                    : _removeSelectedAvatar,
                                child: const Text('Hapus Foto'),
                              ),
                          ],
                        ),
                        const Text(
                          'JPG, PNG, atau WEBP, maksimal 2 MB',
                          style: TextStyle(
                            color: Color(0xFF64748B),
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  _buildField(
                    controller: _usernameController,
                    label: 'Username',
                    icon: Icons.alternate_email,
                    readOnly: true,
                    required: false,
                    hintText: 'Belum diatur',
                  ),
                  const SizedBox(height: 14),
                  _buildField(
                    controller: _nameController,
                    label: 'Nama',
                    icon: Icons.person_outline,
                  ),
                  const SizedBox(height: 14),
                  _buildField(
                    controller: _emailController,
                    label: 'Email',
                    icon: Icons.email_outlined,
                    keyboardType: TextInputType.emailAddress,
                  ),
                  const SizedBox(height: 14),
                  _buildField(
                    controller: _phoneController,
                    label: 'Nomor telepon',
                    icon: Icons.phone_outlined,
                    keyboardType: TextInputType.phone,
                    required: false,
                  ),
                  const SizedBox(height: 24),
                  FilledButton.icon(
                    onPressed: _saving ? null : _saveProfile,
                    icon: _saving
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Icon(Icons.save_outlined),
                    label: Text(_saving ? 'Menyimpan...' : 'Simpan Profil'),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF6245D5),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildField({
    required TextEditingController controller,
    required String label,
    required IconData icon,
    TextInputType? keyboardType,
    bool required = true,
    bool readOnly = false,
    String? hintText,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      textInputAction: TextInputAction.next,
      readOnly: readOnly,
      decoration: InputDecoration(
        labelText: label,
        hintText: hintText,
        prefixIcon: Icon(icon),
        filled: true,
        fillColor: brandCardSurface,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
      ),
      validator: (value) {
        final text = value?.trim() ?? '';
        if (required && text.isEmpty) return '$label wajib diisi.';
        if (label == 'Email' && text.isNotEmpty && !text.contains('@')) {
          return 'Format email tidak valid.';
        }
        return null;
      },
    );
  }
}
