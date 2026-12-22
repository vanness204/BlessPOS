import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';
import 'package:mobile_desktop/features/auth/presentation/pages/pin_page.dart';

const Color employeeNavy = Color(0xFF142D4E);
const Color employeeTeal = Color(0xFF0D9488);

class EmployeeSelectionPage extends StatefulWidget {
  final Map<String, String> outlet;

  const EmployeeSelectionPage({
    super.key,
    required this.outlet,
  });

  @override
  State<EmployeeSelectionPage> createState() =>
      _EmployeeSelectionPageState();
}

class _EmployeeSelectionPageState
    extends State<EmployeeSelectionPage> {
  String? selectedEmployee;
  List<Map<String, String>> employees = [];
  bool loading = true;
  String? loadError;

  @override
  void initState() {
    super.initState();
    _loadEmployees();
  }

  Future<void> _loadEmployees() async {
    try {
      final outletId = widget.outlet['id'] ?? '0';
      final result = await ApiClient.get('/outlets/$outletId/employees');
      final rows = result['data'] as List<dynamic>;
      if (!mounted) return;
      setState(() {
        employees = rows.map((row) {
          final item = row as Map<String, dynamic>;
          return <String, String>{
            'id': item['id'].toString(),
            'name': item['name']?.toString() ?? '-',
            'position': item['position']?.toString() ?? 'Karyawan',
          };
        }).toList();
        loading = false;
        loadError = null;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        loading = false;
        loadError = error.toString();
      });
    }
  }

  void continueSelection() {
    if (selectedEmployee == null) return;

    final employee = employees.firstWhere(
      (item) => item['id'] == selectedEmployee,
    );

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => PinPage(
          outlet: widget.outlet,
          employee: employee,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: brandCardSurface,
      body: BrandPageBackground(
        child: SafeArea(
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 650),
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: 8),
                    BrandGradientHeader(
                      icon: Icons.people_alt_rounded,
                      title: 'Pilih Karyawan',
                      subtitle:
                      'Pilih akun karyawan untuk melanjutkan di ${widget.outlet['name']}.',
                    ),
                    const SizedBox(height: 28),
                    const Text(
                      'DAFTAR KARYAWAN',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFFE7FFF3),
                        letterSpacing: 1,
                      ),
                    ),
                    const SizedBox(height: 14),
                    Expanded(
                      child: loading
                          ? const Center(
                              child: CircularProgressIndicator(
                                color: Colors.white,
                              ),
                            )
                        : loadError != null
                          ? Center(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    loadError!,
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(color: Colors.white),
                                  ),
                                  const SizedBox(height: 12),
                                  OutlinedButton(
                                    onPressed: () {
                                      setState(() {
                                        loading = true;
                                        loadError = null;
                                      });
                                      _loadEmployees();
                                    },
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: Colors.white,
                                      side: const BorderSide(
                                        color: Colors.white70,
                                      ),
                                    ),
                                    child: const Text('Coba Lagi'),
                                  ),
                                ],
                              ),
                            )
                        : employees.isEmpty
                            ? const Center(
                                child: Text(
                                  'Belum ada karyawan aktif di outlet ini.',
                                  style: TextStyle(color: Colors.white),
                                ),
                              )
                            : ListView.separated(
                              itemCount: employees.length,
                              separatorBuilder: (context, index) =>
                                  const SizedBox(height: 12),
                              itemBuilder: (context, index) {
                                final employee = employees[index];
                                final isSelected =
                                    selectedEmployee == employee['id'];

                                return InkWell(
                                  onTap: () {
                                    setState(() {
                                      selectedEmployee = employee['id'];
                                    });
                                  },
                                  borderRadius: BorderRadius.circular(16),
                                  child: Container(
                                    padding: const EdgeInsets.all(18),
                                    decoration: BoxDecoration(
                              gradient: isSelected ? brandGradient : null,
                              color: isSelected ? null : brandCardSurface,
                                      borderRadius: BorderRadius.circular(16),
                                      border: Border.all(
                                        color: isSelected
                                    ? Colors.white.withValues(alpha: 0.4)
                                            : Colors.grey.shade200,
                                        width: isSelected ? 2 : 1,
                                      ),
                                      boxShadow: [
                                        BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.035),
                                          blurRadius: 12,
                                          offset: const Offset(0, 5),
                                        ),
                                      ],
                                    ),
                                    child: Row(
                                      children: [
                                        Container(
                                          width: 48,
                                          height: 48,
                                          decoration: BoxDecoration(
                                            color: isSelected
                                        ? Colors.white.withValues(alpha: 0.18)
                                                : const Color(0xFFE6F4F2),
                                    borderRadius: BorderRadius.circular(12),
                                          ),
                                          child: Icon(
                                            Icons.person_rounded,
                                            color: isSelected
                                                ? Colors.white
                                                : employeeTeal,
                                          ),
                                        ),
                                        const SizedBox(width: 14),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment:
                                                CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                employee['name']!,
                                                style: TextStyle(
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 16,
                                                  color: isSelected
                                                      ? Colors.white
                                                      : employeeNavy,
                                                ),
                                              ),
                                              const SizedBox(height: 5),
                                              Text(
                                                employee['position']!,
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  color: isSelected
                                                      ? const Color(0xFFE2F4F4)
                                                      : Colors.black54,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        Icon(
                                          isSelected
                                              ? Icons.check_circle
                                              : Icons.circle_outlined,
                                          color: isSelected
                                              ? Colors.white
                                              : Colors.grey,
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: BrandGradientButton(
                        height: 52,
                        onPressed: selectedEmployee == null
                            ? null
                            : continueSelection,
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Lanjutkan',
                              style: TextStyle(
                                color: selectedEmployee == null
                                    ? Colors.blueGrey
                                    : Colors.white,
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Icon(
                              Icons.arrow_forward_rounded,
                              size: 19,
                              color: selectedEmployee == null
                                  ? Colors.blueGrey
                                  : Colors.white,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
