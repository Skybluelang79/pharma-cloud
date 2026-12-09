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
VIEWER = "Viewer"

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
    VIEWER,
]

ROLE_PRECEDENCE = [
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
    VIEWER,
]



# module -> list of roles allowed (rw unless role is read-only globally/module-specific)
# "*" means all modules. Auditor is read-only on audit only per spec.
MODULE_ACCESS = {
    "dashboard": ALL_ROLES,
    "accounts": [SUPER_ADMIN, COMPANY_ADMIN],
    "organizations": [SUPER_ADMIN, COMPANY_ADMIN],
    "inventory": [SUPER_ADMIN, COMPANY_ADMIN, PHARMACIST, WAREHOUSE_MANAGER, VIEWER],
    "quality": [SUPER_ADMIN, COMPANY_ADMIN, QUALITY_MANAGER, VIEWER],
    "regulatory": [SUPER_ADMIN, COMPANY_ADMIN, REGULATORY_OFFICER, VIEWER],
    "manufacturing": [SUPER_ADMIN, COMPANY_ADMIN, PRODUCTION_MANAGER, VIEWER],
    "clinical": [SUPER_ADMIN, COMPANY_ADMIN, CLINICAL_RESEARCHER, VIEWER],
    "distribution": [SUPER_ADMIN, COMPANY_ADMIN, WAREHOUSE_MANAGER, VIEWER],
    "documents": [SUPER_ADMIN, COMPANY_ADMIN, QUALITY_MANAGER, REGULATORY_OFFICER, PRODUCTION_MANAGER, VIEWER],
    "crm": [SUPER_ADMIN, COMPANY_ADMIN, SALES_REPRESENTATIVE, VIEWER],
    "audit": [SUPER_ADMIN, COMPANY_ADMIN, AUDITOR],
    "notifications": [role for role in ALL_ROLES if role != AUDITOR],
    "support": [role for role in ALL_ROLES if role != AUDITOR],
    "ai": [role for role in ALL_ROLES if role != AUDITOR],
}

READ_ONLY_ROLES = {AUDITOR, VIEWER}


def get_user_role_names(user):
    if not user or not getattr(user, "is_authenticated", False):
        return []
    if getattr(user, "is_superuser", False):
        return [SUPER_ADMIN]
    try:
        return list(user.groups.values_list("name", flat=True))
    except Exception:
        return []


def is_super_admin(user):
    if not user or not getattr(user, "is_authenticated", False):
        return False
    return bool(
        getattr(user, "is_superuser", False)
        or SUPER_ADMIN in get_user_role_names(user)
    )


def get_primary_role(role_names):
    for role in ROLE_PRECEDENCE:
        if role in role_names:
            return role
    return sorted(role_names)[0] if role_names else None


def is_read_only_role(user):
    return bool(READ_ONLY_ROLES.intersection(get_user_role_names(user)))


def has_module_access(user, module, method="GET"):
    if not user or not getattr(user, "is_authenticated", False):
        return False
    if getattr(user, "is_superuser", False):
        return True
    role_set = set(get_user_role_names(user))
    if not role_set:
        return False
    module_roles = set(MODULE_ACCESS.get(module, []))
    safe_method = method.upper() in ("GET", "HEAD", "OPTIONS")
    if safe_method:
        # Any role that lists the module may read it, including read-only roles.
        return bool(role_set & module_roles)
    # Read-only roles (Auditor, Viewer) never grant write access, but they must
    # not override write roles held alongside them (e.g. Viewer + Pharmacist).
    write_roles = role_set - READ_ONLY_ROLES
    return bool(write_roles & module_roles)
