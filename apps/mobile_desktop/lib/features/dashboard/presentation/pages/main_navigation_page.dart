import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/api/connectivity_monitor.dart';
import 'package:mobile_desktop/core/widgets/bless_pos_logo.dart';
import 'package:mobile_desktop/features/auth/presentation/pages/login_page.dart';
import 'package:mobile_desktop/features/auth/presentation/pages/connection_settings_page.dart';
import 'package:mobile_desktop/features/auth/presentation/pages/profile_page.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/dashboard_page.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/operations_page.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/subscription_page.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/dining_tables_page.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/pos_page.dart';

class MainNavigationPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;

  const MainNavigationPage({
    super.key,
    required this.outlet,
    required this.employee,
  });

  @override
  State<MainNavigationPage> createState() => _MainNavigationPageState();
}

class _MainNavigationPageState extends State<MainNavigationPage> {
  int selectedIndex = 0;
  bool loggingOut = false;
  bool loadingProfile = true;
  bool avatarImageFailed = false;
  bool isTenantOwner = false;
  String? profileName;
  String? avatarUrl;
  String? profileError;
  late final ConnectivityMonitor connectivity;

  @override
  void initState() {
    super.initState();
    connectivity = ConnectivityMonitor(
      probe: ApiClient.checkConnection,
      synchronize: ApiClient.syncPendingSales,
      pendingCount: ApiClient.pendingSalesCount,
    ).start();
    _loadProfile();
  }

  Future<void> _loadProfile({bool refresh = false}) async {
    if (refresh && mounted) {
      setState(() => loadingProfile = true);
    }
    try {
      final response = await ApiClient.get('/user');
      final user = response['data'];
      if (user is! Map<String, dynamic>) {
        throw const FormatException('Data profil dari API tidak valid.');
      }
      if (!mounted) return;
      setState(() {
        profileName = user['name']?.toString();
        avatarUrl = user['avatar_url']?.toString();
        isTenantOwner = user['account_type'] == 'tenant';
        avatarImageFailed = false;
        loadingProfile = false;
        profileError = avatarUrl == null || avatarUrl!.isEmpty
            ? 'Foto profil belum diunggah pada akun website.'
            : null;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        loadingProfile = false;
        profileError = error.toString();
      });
    }
  }

  Future<void> _openProfile() async {
    final updated = await Navigator.of(context)
        .push<bool>(MaterialPageRoute(builder: (_) => const ProfilePage()));
    if (!mounted) return;
    if (updated == true) await _loadProfile(refresh: true);
  }

  void _markAvatarImageFailed() {
    if (avatarImageFailed) return;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || avatarImageFailed) return;
      setState(() {
        avatarImageFailed = true;
        profileError =
            'Foto profil gagal dimuat. Periksa WEBSITE_URL, storage:link, '
            'dan akses website dari HP.';
      });
    });
  }

  @override
  void dispose() {
    connectivity.dispose();
    super.dispose();
  }

  List<NavigationItem> get menuItems => [
    NavigationItem('Dashboard', Icons.dashboard_outlined),
    NavigationItem('Transaksi POS', Icons.point_of_sale_outlined),
    NavigationItem('Riwayat Transaksi', Icons.receipt_long_outlined),
    NavigationItem('Produk', Icons.inventory_2_outlined),
    NavigationItem('Master Kategori', Icons.category_outlined),
    NavigationItem('Inventory', Icons.warehouse_outlined),
    NavigationItem('Pembelian', Icons.shopping_cart_outlined),
    NavigationItem('Supplier', Icons.local_shipping_outlined),
    NavigationItem('CRM Pelanggan', Icons.groups_outlined),
    NavigationItem('Reservasi', Icons.event_available_outlined),
    NavigationItem('Loyalitas', Icons.loyalty_outlined),
    NavigationItem('Gift Card', Icons.card_giftcard_outlined),
    NavigationItem('Foodcourt', Icons.storefront_outlined),
    NavigationItem('Karyawan', Icons.people_outline),
    NavigationItem('Laporan', Icons.bar_chart_outlined),
    NavigationItem('Pengaturan', Icons.settings_outlined),
    const NavigationItem('Meja & Pesanan QR', Icons.table_restaurant_outlined),
    if (isTenantOwner)
      const NavigationItem('Pembayaran Paket', Icons.credit_card_outlined),
    const NavigationItem('Koneksi Server', Icons.wifi_tethering_outlined),
  ];

  Future<void> logout() async {
    setState(() => loggingOut = true);
    String? logoutError;
    try {
      await ApiClient.post('/logout', {});
    } catch (error) {
      logoutError = error.toString();
    } finally {
      await ApiClient.clearSession();
    }
    if (!mounted) return;
    if (logoutError != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Sesi dihapus dari perangkat, tetapi logout API gagal: $logoutError',
          ),
        ),
      );
    }
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const LoginPage()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final isWide = MediaQuery.sizeOf(context).width >= 760;
    return Scaffold(
      backgroundColor: const Color(0xFFF4F6FB),
      body: SafeArea(
        child: Row(
          children: [
            if (isWide) _buildSidebar(),
            Expanded(
              child: Column(
                children: [
                  _buildHeader(),
                  Expanded(child: _buildPage()),
                ],
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: isWide ? null : _buildBottomNavigation(),
    );
  }

  Widget _buildHeader() {
    return Container(
      height: 62,
      padding: const EdgeInsets.symmetric(horizontal: 18),
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(bottom: BorderSide(color: Color(0xFFE7EAF0))),
      ),
      child: Row(
        children: [
          const BlessPosLogo(size: 36),
          const SizedBox(width: 10),
          const Text(
            'BLESS POS',
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.w900,
              color: Color(0xFF33208F),
            ),
          ),
          const Spacer(),
          Flexible(
            child: Text(
              widget.outlet['name'] ?? 'Outlet',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
            ),
          ),
          const SizedBox(width: 8),
          _buildConnectivityIndicator(),
          const SizedBox(width: 12),
          Tooltip(
            message: profileError == null
                ? 'Tekan untuk mengubah profil'
                : 'Tekan untuk mengubah profil. $profileError',
            child: GestureDetector(
              onTap: _openProfile,
              child: CircleAvatar(
                radius: 16,
                backgroundColor: const Color(0xFF6D45D8),
                child: loadingProfile
                    ? const SizedBox(
                        width: 14,
                        height: 14,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : avatarUrl == null ||
                          avatarUrl!.isEmpty ||
                          avatarImageFailed
                    ? _avatarInitial
                    : ClipOval(
                        child: Image.network(
                          avatarUrl!,
                          key: ValueKey(avatarUrl),
                          width: 32,
                          height: 32,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) {
                            _markAvatarImageFailed();
                            return _avatarInitial;
                          },
                        ),
                      ),
              ),
            ),
          ),
          IconButton(
            tooltip: 'Keluar',
            onPressed: loggingOut ? null : logout,
            icon: loggingOut
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.logout_rounded, color: Color(0xFF64748B)),
          ),
        ],
      ),
    );
  }

  Widget get _avatarInitial {
    final profile = profileName?.trim();
    final employee = widget.employee['name']?.trim();
    final name = profile?.isNotEmpty == true
        ? profile!
        : employee?.isNotEmpty == true
        ? employee!
        : 'U';
    return Text(
      name.substring(0, 1).toUpperCase(),
      style: const TextStyle(color: Colors.white, fontSize: 12),
    );
  }

  Widget _buildConnectivityIndicator() {
    return AnimatedBuilder(
      animation: connectivity,
      builder: (context, _) {
        final status = connectivity.status;
        final color = switch (status) {
          ApiConnectivity.online => const Color(0xFF168A66),
          ApiConnectivity.offline => const Color(0xFFC2410C),
          ApiConnectivity.checking => const Color(0xFF64748B),
        };
        final icon = switch (status) {
          ApiConnectivity.online => Icons.cloud_done_outlined,
          ApiConnectivity.offline => Icons.cloud_off_outlined,
          ApiConnectivity.checking => Icons.cloud_sync_outlined,
        };
        final label = switch (status) {
          ApiConnectivity.online => 'Online',
          ApiConnectivity.offline => 'Offline',
          ApiConnectivity.checking => 'Memeriksa',
        };
        final details = [
          label,
          if (connectivity.queuedSales > 0)
            '${connectivity.queuedSales} antrean',
          if (connectivity.syncError != null) connectivity.syncError!,
        ].join(' • ');
        final showLabel = MediaQuery.sizeOf(context).width >= 520;
        return Tooltip(
          message: details,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(icon, size: 17, color: color),
                if (showLabel) ...[
                  const SizedBox(width: 4),
                  Text(
                    label,
                    style: TextStyle(
                      color: color,
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  if (connectivity.queuedSales > 0) ...[
                    const SizedBox(width: 4),
                    Text(
                      '${connectivity.queuedSales}',
                      style: TextStyle(
                        color: color,
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                ],
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildSidebar() {
    return Container(
      width: 218,
      color: const Color(0xFF33208F),
      child: Column(
        children: [
          const Padding(
            padding: EdgeInsets.fromLTRB(18, 22, 18, 14),
            child: Align(
              alignment: Alignment.centerLeft,
              child: Text(
                'MENU UTAMA',
                style: TextStyle(
                  color: Color(0xFFC9BEF7),
                  fontSize: 10,
                  fontWeight: FontWeight.bold,
                  letterSpacing: 1,
                ),
              ),
            ),
          ),
          Expanded(
            child: ListView.builder(
              itemCount: menuItems.length,
              itemBuilder: (_, index) => _buildMenuItem(index),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(14),
            child: Text(
              widget.employee['name'] ?? '',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(color: Colors.white70, fontSize: 11),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMenuItem(int index) {
    final item = menuItems[index];
    final selected = selectedIndex == index;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
      child: ListTile(
        dense: true,
        selected: selected,
        selectedTileColor: const Color(0xFF6245D5),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(9)),
        leading: Icon(
          item.icon,
          size: 20,
          color: selected ? Colors.white : const Color(0xFFD8D1F5),
        ),
        title: Text(
          item.title,
          style: TextStyle(
            fontSize: 12,
            fontWeight: selected ? FontWeight.bold : FontWeight.normal,
            color: Colors.white,
          ),
        ),
        onTap: () => setState(() => selectedIndex = index),
      ),
    );
  }

  Widget _buildBottomNavigation() {
    final paymentIndex = menuItems.indexWhere(
      (item) => item.title == 'Pembayaran Paket',
    );
    final mobileIndexes = paymentIndex >= 0 ? [0, 1, paymentIndex] : [0, 1, 2];
    final selected = mobileIndexes.indexOf(selectedIndex);
    return NavigationBar(
      selectedIndex: selected < 0 ? mobileIndexes.length : selected,
      onDestinationSelected: (index) {
        if (index == mobileIndexes.length) {
          _openMoreMenu();
        } else {
          setState(() => selectedIndex = mobileIndexes[index]);
        }
      },
      destinations: [
        ...mobileIndexes.map((index) {
          final item = menuItems[index];
          return NavigationDestination(
            icon: Icon(item.icon),
            label: item.title,
          );
        }),
        const NavigationDestination(
          icon: Icon(Icons.more_horiz),
          label: 'Lainnya',
        ),
      ],
    );
  }

  Future<void> _openMoreMenu() async {
    final index = await showModalBottomSheet<int>(
      context: context,
      builder: (context) => SafeArea(
        child: ListView(
          shrinkWrap: true,
          children: [
            for (var itemIndex = 3; itemIndex < menuItems.length; itemIndex++)
              ListTile(
                leading: Icon(menuItems[itemIndex].icon),
                title: Text(menuItems[itemIndex].title),
                onTap: () => Navigator.pop(context, itemIndex),
              ),
          ],
        ),
      ),
    );
    if (!mounted || index == null) return;
    setState(() => selectedIndex = index);
  }

  Widget _buildPage() {
    return switch (selectedIndex) {
      0 => DashboardPage(outlet: widget.outlet, employee: widget.employee),
      1 => PosPage(outlet: widget.outlet, employee: widget.employee),
      2 => OperationsPage(
        module: OperationsModule.transactions,
        outlet: widget.outlet,
      ),
      3 => OperationsPage(
        module: OperationsModule.products,
        outlet: widget.outlet,
      ),
      4 => OperationsPage(
        module: OperationsModule.categories,
        outlet: widget.outlet,
      ),
      5 => OperationsPage(
        module: OperationsModule.inventory,
        outlet: widget.outlet,
      ),
      6 => OperationsPage(
        module: OperationsModule.purchases,
        outlet: widget.outlet,
      ),
      7 => OperationsPage(
        module: OperationsModule.suppliers,
        outlet: widget.outlet,
      ),
      8 => OperationsPage(
        module: OperationsModule.customers,
        outlet: widget.outlet,
      ),
      9 => OperationsPage(
        module: OperationsModule.reservations,
        outlet: widget.outlet,
      ),
      10 => OperationsPage(
        module: OperationsModule.loyalty,
        outlet: widget.outlet,
      ),
      11 => OperationsPage(
        module: OperationsModule.giftCards,
        outlet: widget.outlet,
      ),
      12 => OperationsPage(
        module: OperationsModule.foodcourt,
        outlet: widget.outlet,
      ),
      13 => OperationsPage(
        module: OperationsModule.employees,
        outlet: widget.outlet,
      ),
      14 => OperationsPage(
        module: OperationsModule.reports,
        outlet: widget.outlet,
      ),
      15 => OperationsPage(
        module: OperationsModule.settings,
        outlet: widget.outlet,
      ),
      16 => DiningTablesPage(outlet: widget.outlet),
      17 =>
        isTenantOwner
            ? const SubscriptionPage()
            : const ConnectionSettingsPage(),
      18 => const ConnectionSettingsPage(),
      _ => const Center(child: Text('Menu tidak ditemukan.')),
    };
  }
}

class NavigationItem {
  final String title;
  final IconData icon;

  const NavigationItem(this.title, this.icon);
}
