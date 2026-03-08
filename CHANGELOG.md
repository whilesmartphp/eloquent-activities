# Changelog

All notable changes to `eloquent-activities` will be documented in this file.

## [1.0.0] - 2024-03-08

### Added
- Initial release
- Actor-Action-Subject pattern for activity tracking
- Polymorphic relationships for actor, subject, and context
- Activity sources: manual, webhook, api, system, integration
- Flexible properties and metadata storage
- Query scopes: forActor, forSubject, inContext, byAction, bySource, inDateRange
- HasActivities trait for easy model integration
- API routes for listing and creating activities
- Workspace and project scoping support
- Configurable routes, middleware, and features
- Comprehensive test suite with Orchestra Testbench
- Full documentation and examples
