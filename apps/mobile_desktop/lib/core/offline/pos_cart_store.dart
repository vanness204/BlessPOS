import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

class PosCartStore {
  Future<Map<int, int>> load(String outletId) async {
    final preferences = await SharedPreferences.getInstance();
    final raw = preferences.getString(_key(outletId));
    if (raw == null) return {};

    final decoded = jsonDecode(raw);
    if (decoded is! Map<String, dynamic>) {
      throw const FormatException('Keranjang lokal tidak valid.');
    }

    final cart = <int, int>{};
    for (final entry in decoded.entries) {
      final productId = int.tryParse(entry.key);
      final quantity = int.tryParse(entry.value.toString());
      if (productId == null || quantity == null || quantity < 1) {
        throw const FormatException('Data keranjang lokal tidak valid.');
      }
      cart[productId] = quantity;
    }
    return cart;
  }

  Future<void> save(String outletId, Map<int, int> cart) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(
      _key(outletId),
      jsonEncode(cart.map((id, quantity) => MapEntry(id.toString(), quantity))),
    );
  }

  Future<void> clear(String outletId) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove(_key(outletId));
  }

  String _key(String outletId) => 'blesspos_pos_cart_$outletId';
}
