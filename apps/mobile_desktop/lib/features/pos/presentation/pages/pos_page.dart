import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/offline/pos_cart_store.dart';
import 'package:mobile_desktop/core/utils/api_number.dart';
import 'package:mobile_desktop/core/widgets/bless_pos_logo.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

import 'payment_page.dart';
import 'dining_tables_page.dart';

const Color posNavy = Color(0xFF142D4E);
const Color posTeal = Color(0xFF0D9488);

class PosProduct {
  final int id;
  final String name;
  final String category;
  final int price;
  final int variantId;
  final int stock;
  final IconData icon;
  final String? imageUrl;

  const PosProduct({
    required this.id,
    required this.name,
    required this.category,
    required this.price,
    required this.variantId,
    required this.stock,
    required this.icon,
    required this.imageUrl,
  });
}

class PosPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;

  const PosPage({super.key, required this.outlet, required this.employee});

  @override
  State<PosPage> createState() => _PosPageState();
}

class _PosPageState extends State<PosPage> {
  String selectedCategory = 'Semua';
  Map<String, dynamic>? selectedTableSession;

  final Map<int, int> cart = {};
  final Map<int, String> cartNotes = {};
  final PosCartStore _cartStore = PosCartStore();
  List<PosProduct> products = [];
  bool loadingProducts = true;
  String? productsError;
  List<String> get categories => [
    'Semua',
    ...products
        .map((product) => product.category)
        .where((category) => category.isNotEmpty)
        .toSet(),
  ];

  @override
  void initState() {
    super.initState();
    _loadProducts();
  }

  Future<void> _loadProducts() async {
    try {
      final outletId = widget.outlet['id'] ?? '0';
      final response = await ApiClient.get('/outlets/$outletId/products');
      final rows = response['data'] as List<dynamic>;
      final loadedProducts = rows
          .map((row) {
            final item = row as Map<String, dynamic>;
            return PosProduct(
              id: int.parse(item['id'].toString()),
              variantId: int.parse(item['variant_id'].toString()),
              name: item['name']?.toString() ?? '-',
              category: item['category']?.toString() ?? 'Lainnya',
              price: apiNumber(item['selling_price']).round(),
              stock: apiNumber(item['stock']).floor(),
              icon: Icons.restaurant_menu_rounded,
              imageUrl: item['image_url']?.toString(),
            );
          })
          .where((product) => product.stock > 0)
          .toList();
      final savedCart = await _cartStore.load(outletId);
      final savedNotes = await _cartStore.loadNotes(outletId);
      final restoredCart = <int, int>{};
      for (final entry in savedCart.entries) {
        final matching = loadedProducts.where(
          (product) => product.id == entry.key,
        );
        if (matching.isEmpty) continue;
        final available = matching.first.stock;
        restoredCart[entry.key] = entry.value.clamp(1, available).toInt();
      }
      await _cartStore.save(outletId, restoredCart);
      if (!mounted) return;
      setState(() {
        products = loadedProducts;
        cart
          ..clear()
          ..addAll(restoredCart);
        cartNotes
          ..clear()
          ..addAll(savedNotes);
        loadingProducts = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        loadingProducts = false;
        productsError = error.toString();
      });
    }
  }

  int get totalItems => cart.values.fold(0, (sum, qty) => sum + qty);

  int get subtotal {
    return products.fold(0, (sum, product) {
      return sum + product.price * (cart[product.id] ?? 0);
    });
  }

  String formatRupiah(int value) {
    final digits = value.toString();
    final result = StringBuffer();

    for (int i = 0; i < digits.length; i++) {
      result.write(digits[i]);
      final remaining = digits.length - i - 1;
      if (remaining > 0 && remaining % 3 == 0) {
        result.write('.');
      }
    }

    return 'Rp ${result.toString()}';
  }

  Future<void> addProduct(PosProduct product) async {
    if ((cart[product.id] ?? 0) >= product.stock) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Stok produk tidak mencukupi.')),
      );
      return;
    }
    setState(() {
      cart[product.id] = (cart[product.id] ?? 0) + 1;
    });
    await _persistCart();
  }

  Future<void> decreaseProduct(PosProduct product) async {
    setState(() {
      final quantity = cart[product.id] ?? 0;

      if (quantity <= 1) {
        cart.remove(product.id);
      } else {
        cart[product.id] = quantity - 1;
      }
    });
    await _persistCart();
  }

  Future<void> removeProduct(PosProduct product) async {
    setState(() {
      cart.remove(product.id);
      cartNotes.remove(product.id);
    });
    await _persistCart();
  }

  Future<void> _persistCart() async {
    try {
      await _cartStore.save(widget.outlet['id'] ?? '0', cart);
      await _cartStore.saveNotes(widget.outlet['id'] ?? '0', cartNotes);
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Keranjang belum tersimpan di perangkat: $error'),
        ),
      );
    }
  }

  Future<void> checkout() async {
    if (cart.isEmpty) return;

    final items = products
        .where((product) => (cart[product.id] ?? 0) > 0)
        .map(
          (product) => {
            'id': product.id,
            'variant_id': product.variantId,
            'name': product.name,
            'price': product.price,
            'quantity': cart[product.id]!,
            'note': cartNotes[product.id]?.trim(),
          },
        )
        .toList();

    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => PaymentPage(
          outlet: widget.outlet,
          employee: widget.employee,
          items: items,
          total: subtotal,
          tableSessionId: selectedTableSession == null
              ? null
              : int.parse(selectedTableSession!['id'].toString()),
          onSaleCompleted: _clearCartAfterSale,
        ),
      ),
    );

    if (result != null && mounted) {
      String? clearError;
      try {
        await _cartStore.clear(widget.outlet['id'] ?? '0');
        await _cartStore.clearNotes(widget.outlet['id'] ?? '0');
      } catch (error) {
        clearError = error.toString();
      }

      if (!mounted) return;
      setState(() {
        cart.clear();
        cartNotes.clear();
      });
      if (clearError == null) await _loadProducts();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            clearError != null
                ? 'Transaksi selesai, tetapi keranjang lokal gagal dihapus: $clearError'
                : result == 'pending'
                ? 'Transaksi tersimpan offline dan menunggu sinkronisasi.'
                : 'Transaksi berhasil diselesaikan.',
          ),
        ),
      );
    }
  }

  Future<void> chooseTable() async {
    final selected = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(
        builder: (_) =>
            DiningTablesPage(outlet: widget.outlet, selectionMode: true),
      ),
    );
    if (!mounted || selected == null) return;
    setState(() => selectedTableSession = selected);
  }

  Future<void> _clearCartAfterSale() async {
    if (mounted) {
      setState(() {
        cart.clear();
        cartNotes.clear();
      });
    }
    await _cartStore.clear(widget.outlet['id'] ?? '0');
    await _cartStore.clearNotes(widget.outlet['id'] ?? '0');
  }

  Widget buildProductCard(PosProduct product) {
    final quantity = cart[product.id] ?? 0;

    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: brandCardSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: const [
          BoxShadow(
            color: Color(0x08000000),
            blurRadius: 8,
            offset: Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Expanded(
            child: InkWell(
              onTap: () => addProduct(product),
              borderRadius: BorderRadius.circular(10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: SizedBox.expand(
                        child:
                            product.imageUrl == null ||
                                product.imageUrl!.isEmpty
                            ? ColoredBox(
                                color: const Color(0xFFE6F4F2),
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(
                                      product.icon,
                                      size: 34,
                                      color: posTeal,
                                    ),
                                    const SizedBox(height: 4),
                                    const Text(
                                      'Foto belum tersedia',
                                      style: TextStyle(
                                        fontSize: 9,
                                        color: Colors.black54,
                                      ),
                                    ),
                                  ],
                                ),
                              )
                            : Image.network(
                                product.imageUrl!,
                                fit: BoxFit.cover,
                                loadingBuilder: (context, child, progress) {
                                  if (progress == null) return child;
                                  return const ColoredBox(
                                    color: Color(0xFFE6F4F2),
                                    child: Center(
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                      ),
                                    ),
                                  );
                                },
                                errorBuilder: (context, error, stackTrace) =>
                                    ColoredBox(
                                      color: const Color(0xFFE6F4F2),
                                      child: Column(
                                        mainAxisAlignment:
                                            MainAxisAlignment.center,
                                        children: [
                                          const Icon(
                                            Icons.broken_image_outlined,
                                            size: 34,
                                            color: posTeal,
                                          ),
                                          const SizedBox(height: 4),
                                          const Text(
                                            'Gambar gagal dimuat',
                                            style: TextStyle(
                                              fontSize: 9,
                                              color: Colors.black54,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                              ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    product.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: posNavy,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    formatRupiah(product.price),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12,
                      color: posTeal,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 4),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              IconButton(
                tooltip: 'Kurangi ${product.name}',
                onPressed: quantity == 0
                    ? null
                    : () => decreaseProduct(product),
                visualDensity: VisualDensity.compact,
                constraints: const BoxConstraints.tightFor(
                  width: 34,
                  height: 34,
                ),
                padding: EdgeInsets.zero,
                icon: const Icon(Icons.remove_circle_outline, size: 22),
                color: posTeal,
              ),
              Text(
                '$quantity',
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.bold,
                  color: posNavy,
                ),
              ),
              IconButton(
                tooltip: 'Tambah ${product.name}',
                onPressed: () => addProduct(product),
                visualDensity: VisualDensity.compact,
                constraints: const BoxConstraints.tightFor(
                  width: 34,
                  height: 34,
                ),
                padding: EdgeInsets.zero,
                icon: const Icon(Icons.add_circle_outline, size: 22),
                color: posTeal,
              ),
            ],
          ),
        ],
      ),
    );
  }

  Future<void> editCartNote(
    PosProduct product, {
    StateSetter? setModalState,
  }) async {
    final note = await showDialog<String>(
      context: context,
      builder: (_) => _CartNoteDialog(
        productName: product.name,
        initialNote: cartNotes[product.id],
      ),
    );
    if (!mounted || note == null) return;
    setState(() {
      if (note.isEmpty) {
        cartNotes.remove(product.id);
      } else {
        cartNotes[product.id] = note;
      }
    });
    setModalState?.call(() {});
    await _persistCart();
  }

  Widget buildCart({StateSetter? setModalState}) {
    final cartProducts = products
        .where((product) => (cart[product.id] ?? 0) > 0)
        .toList();

    return Container(
      width: 340,
      decoration: const BoxDecoration(
        color: brandCardSurface,
        border: Border(left: BorderSide(color: Color(0xFFE5E7EB))),
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(20),
            child: Row(
              children: [
                const Icon(Icons.shopping_cart_outlined, color: posNavy),
                const SizedBox(width: 10),
                const Expanded(
                  child: Text(
                    'Keranjang Pesanan',
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.bold,
                      color: posNavy,
                    ),
                  ),
                ),
                Text(
                  '$totalItems item',
                  style: const TextStyle(color: Colors.black54),
                ),
              ],
            ),
          ),
          const Divider(height: 1),
          Expanded(
            child: cartProducts.isEmpty
                ? const Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.shopping_basket_outlined,
                          size: 55,
                          color: Colors.black26,
                        ),
                        SizedBox(height: 12),
                        Text(
                          'Keranjang masih kosong',
                          style: TextStyle(color: Colors.black54),
                        ),
                      ],
                    ),
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: cartProducts.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 14),
                    itemBuilder: (context, index) {
                      final product = cartProducts[index];
                      final quantity = cart[product.id] ?? 0;
                      final note = cartNotes[product.id];

                      return Dismissible(
                        key: ValueKey('cart-${product.id}'),
                        direction: DismissDirection.endToStart,
                        background: Container(
                          alignment: Alignment.centerRight,
                          padding: const EdgeInsets.only(right: 16),
                          decoration: BoxDecoration(
                            color: Colors.red.shade50,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Icon(
                            Icons.delete_outline,
                            color: Colors.red,
                          ),
                        ),
                        onDismissed: (_) => removeProduct(product),
                        child: Row(
                          children: [
                            Expanded(
                              child: InkWell(
                                onTap: () => editCartNote(
                                  product,
                                  setModalState: setModalState,
                                ),
                                borderRadius: BorderRadius.circular(8),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      product.name,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w600,
                                        color: posNavy,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      formatRupiah(product.price * quantity),
                                      style: const TextStyle(
                                        color: Colors.black54,
                                        fontSize: 12,
                                      ),
                                    ),
                                    if (note != null && note.isNotEmpty) ...[
                                      const SizedBox(height: 4),
                                      Text(
                                        'Catatan: $note',
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          color: posTeal,
                                          fontSize: 11,
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ),
                            IconButton(
                              tooltip: 'Tambah catatan',
                              onPressed: () => editCartNote(
                                product,
                                setModalState: setModalState,
                              ),
                              icon: const Icon(Icons.edit_note_outlined),
                              color: posTeal,
                            ),
                            IconButton(
                              onPressed: () => decreaseProduct(product),
                              icon: const Icon(Icons.remove_circle_outline),
                              color: posTeal,
                            ),
                            Text(
                              '$quantity',
                              style: const TextStyle(
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            IconButton(
                              onPressed: () => addProduct(product),
                              icon: const Icon(Icons.add_circle_outline),
                              color: posTeal,
                            ),
                          ],
                        ),
                      );
                    },
                  ),
          ),
          const Divider(height: 1),
          Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Subtotal',
                      style: TextStyle(color: Colors.black54),
                    ),
                    Text(
                      formatRupiah(subtotal),
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        color: posNavy,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Total',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: posNavy,
                      ),
                    ),
                    Text(
                      formatRupiah(subtotal),
                      style: const TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.bold,
                        color: posTeal,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                SizedBox(
                  width: double.infinity,
                  height: 50,
                  child: ElevatedButton(
                    onPressed: cart.isEmpty ? null : checkout,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: posTeal,
                      foregroundColor: Colors.white,
                      disabledBackgroundColor: Colors.grey.shade300,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: const Text(
                      'Lanjut Pembayaran',
                      style: TextStyle(fontWeight: FontWeight.bold),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  void showMobileCart() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) => SafeArea(
            child: SizedBox(
              height: MediaQuery.of(context).size.height * 0.8,
              child: ClipRRect(
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(22),
                ),
                child: buildCart(setModalState: setModalState),
              ),
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.transparent,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            final isDesktop = constraints.maxWidth >= 850;

            final filteredProducts = selectedCategory == 'Semua'
                ? products
                : products
                      .where((p) => p.category == selectedCategory)
                      .toList();

            return Column(
              children: [
                Container(
                  color: brandCardSurface,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 20,
                    vertical: 15,
                  ),
                  child: Row(
                    children: [
                      const BlessPosLogo(size: 42),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              widget.outlet['name'] ?? 'Outlet',
                              style: const TextStyle(
                                color: posNavy,
                                fontWeight: FontWeight.bold,
                                fontSize: 15,
                              ),
                            ),
                            Text(
                              'Kasir: ${widget.employee['name'] ?? '-'}',
                              style: const TextStyle(
                                color: Colors.black54,
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        tooltip: selectedTableSession == null
                            ? 'Pilih meja'
                            : 'Ganti meja',
                        onPressed: chooseTable,
                        icon: Icon(
                          Icons.table_restaurant_outlined,
                          color: selectedTableSession == null
                              ? posNavy
                              : posTeal,
                        ),
                      ),
                      if (selectedTableSession != null)
                        Flexible(
                          child: Text(
                            '${selectedTableSession!['floor']} · '
                            '${selectedTableSession!['table_number']}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              color: posTeal,
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      if (isDesktop)
                        const Text(
                          'BLESS POS',
                          style: TextStyle(
                            color: posTeal,
                            fontWeight: FontWeight.bold,
                            letterSpacing: 1,
                          ),
                        ),
                      if (!isDesktop)
                        IconButton(
                          onPressed: showMobileCart,
                          icon: const Icon(
                            Icons.shopping_cart_outlined,
                            color: posNavy,
                          ),
                        ),
                    ],
                  ),
                ),
                Expanded(
                  child: Row(
                    children: [
                      Expanded(
                        child: Padding(
                          padding: const EdgeInsets.all(18),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Pilih Produk',
                                style: TextStyle(
                                  fontSize: 23,
                                  fontWeight: FontWeight.bold,
                                  color: posNavy,
                                ),
                              ),
                              const SizedBox(height: 5),
                              const Text(
                                'Pilih produk untuk ditambahkan ke pesanan.',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: Colors.black54,
                                ),
                              ),
                              const SizedBox(height: 18),
                              SizedBox(
                                height: 40,
                                child: ListView.separated(
                                  scrollDirection: Axis.horizontal,
                                  itemCount: categories.length,
                                  separatorBuilder: (_, _) =>
                                      const SizedBox(width: 8),
                                  itemBuilder: (context, index) {
                                    final category = categories[index];
                                    final active = selectedCategory == category;

                                    return ChoiceChip(
                                      label: Text(category),
                                      selected: active,
                                      onSelected: (_) {
                                        setState(() {
                                          selectedCategory = category;
                                        });
                                      },
                                      selectedColor: posTeal,
                                      backgroundColor: brandCardSurface,
                                      labelStyle: TextStyle(
                                        color: active ? Colors.white : posNavy,
                                        fontWeight: FontWeight.w600,
                                      ),
                                      side: BorderSide(
                                        color: active
                                            ? posTeal
                                            : Colors.grey.shade300,
                                      ),
                                    );
                                  },
                                ),
                              ),
                              const SizedBox(height: 16),
                              Expanded(
                                child: loadingProducts
                                    ? const Center(
                                        child: CircularProgressIndicator(),
                                      )
                                    : productsError != null
                                    ? Center(child: Text(productsError!))
                                    : filteredProducts.isEmpty
                                    ? const Center(
                                        child: Text(
                                          'Belum ada produk tersedia di outlet ini.',
                                        ),
                                      )
                                    : GridView.builder(
                                        itemCount: filteredProducts.length,
                                        gridDelegate:
                                            SliverGridDelegateWithFixedCrossAxisCount(
                                              crossAxisCount: isDesktop ? 3 : 2,
                                              crossAxisSpacing: 12,
                                              mainAxisSpacing: 12,
                                              childAspectRatio: isDesktop
                                                  ? 1.05
                                                  : 0.9,
                                            ),
                                        itemBuilder: (context, index) {
                                          return buildProductCard(
                                            filteredProducts[index],
                                          );
                                        },
                                      ),
                              ),
                              if (!isDesktop)
                                SizedBox(
                                  width: double.infinity,
                                  height: 50,
                                  child: ElevatedButton.icon(
                                    onPressed: showMobileCart,
                                    icon: const Icon(
                                      Icons.shopping_cart_outlined,
                                    ),
                                    label: Text(
                                      'Keranjang ($totalItems) • ${formatRupiah(subtotal)}',
                                    ),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: posTeal,
                                      foregroundColor: Colors.white,
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                      if (isDesktop) buildCart(),
                    ],
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _CartNoteDialog extends StatefulWidget {
  final String productName;
  final String? initialNote;

  const _CartNoteDialog({required this.productName, required this.initialNote});

  @override
  State<_CartNoteDialog> createState() => _CartNoteDialogState();
}

class _CartNoteDialogState extends State<_CartNoteDialog> {
  late final TextEditingController _controller;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: widget.initialNote);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text('Catatan ${widget.productName}'),
      content: TextField(
        controller: _controller,
        autofocus: true,
        maxLength: 500,
        maxLines: 3,
        decoration: const InputDecoration(
          hintText: 'Contoh: kurang pedas, tanpa bawang',
          border: OutlineInputBorder(),
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(context, _controller.text.trim()),
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}
