"""Role definitions and access rules for Pharma Cloud RBAC."""

SUPER_ADMIN = "Super Admin"
COMPANY_ADMIN = "Company Admin"
PHARMACIST = "Pharmacist"
QUALITY_MANAGER = "Quality Manager"
REGULATORY_OFFICER = "Regulatory Officer"
PRODUCTION_MANAGER = "Production Manager"
WAREHOUSE_MANAGER = "Warehouse Manager"
CLINICAL_RESEARCHER = "Clinical Researcher"
SALES_REPRESENTATIVE = "Sales Representative"
AUDITOR = "Auditor"

ALL_ROLES = [
    SUPER_ADMIN,
    COMPANY_ADMIN,
    PHARMACIST,
    QUALITY_MANAGER,
    REGULATORY_OFFICER,
    PRODUCTION_MANAGER,
    WAREHOUSE_MANAGER,
    CLINICAL_RESEARCHER,
    SALES_REPRESENTATIVE,
    AUDITOR,
]

# module -> list of roles allowed (rw unless role is read-only globally/module-specific)
# "*" means all modules. Auditor is read-only on audit only per spec.
MODULE_ACCESS = {
    "accounts": [SUPER_ADMIN, COMPANY_ADMIN],
    "organizations": [SUPER_ADMIN, COMPANY_ADMIN],
    "inventory": [SUPER_ADMIN, COMPANY_ADMIN, PHARMACIST, WAREHOUSE_MANAGER],
    "quality": [SUPER_ADMIN, COMPANY_ADMIN, QUALITY_MANAGER],
    "regulatory": [SUPER_ADMIN, COMPANY_ADMIN, REGULATORY_OFFICER],
    "manufacturing": [SUPER_ADMIN, COMPANY_ADMIN, PRODUCTION_MANAGER],
    "clinical": [SUPER_ADMIN, COMPANY_ADMIN, CLINICAL_RESEARCHER],
    "distribution": [SUPER_ADMIN, COMPANY_ADMIN, WAREHOUSE_MANAGER],
    "documents": [SUPER_ADMIN, COMPANY_ADMIN, QUALITY_MANAGER, REGULATORY_OFFICER, PRODUCTION_MANAGER],
    "crm": [SUPER_ADMIN, COMPANY_ADMIN, SALES_REPRESENTATIVE],
    "audit": [SUPER_ADMIN, COMPANY_ADMIN, AUDITOR],
    "notifications": ALL_ROLES,
}

READ_ONLY_ROLES = {AUDITOR}


def get_user_role_names(user):
    if not user or not getattr(user, "is_authenticated", False):
        return []
    if getattr(user, "is_superuser", False):
        return [SUPER_ADMIN]
    try:
        names = list(user.groups.values_list("name", flat=True))
    except Exception:
        names = []
    # Staff without explicit role treated as Super Admin for platform access
    if not names and getattr(user, "is_staff", False):
        return [SUPER_ADMIN]
    return names


def is_read_only_role(user):
    roles = get_user_role_names(user)
    return bool(roles) and all(r in READ_ONLY_ROLES for r in roles)


def has_module_access(user, module, method="GET"):
    if not user or not getattr(user, "is_authenticated", False):
        return False
    if getattr(user, "is_superuser", False):
        return True
    roles = get_user_role_names(user)
    if not roles:
        return False
    # Auditor: read-only access limited to audit module
    if set(roles).issubset(READ_ONLY_ROLES):
        if method.upper() not in ("GET", "HEAD", "OPTIONS"):
            return False
        return module == "audit"
    allowed = MODULE_ACCESS.get(module, [])
    if any(r in allowed for r in roles):
        # any non-read-only role grants write where allowed
        return True
    return False
