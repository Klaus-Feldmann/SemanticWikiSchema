local p = {}
local cache = {}
local php

function p.setupInterface()
    p.setupInterface = nil
    php = mw_interface
    mw_interface = nil
    mw.swsbase.wikidata = p
    package.loaded['mw.swsbase.wikidata'] = p
end

local function backend()
    local extensions = mw.ext or {}
    local api = extensions.UnlinkedWikibase or extensions.unlinkedwikibase
    if not api or type(api.getEntityObject or api.getEntity) ~= 'function' then
        error('mw.swsbase.wikidata requires UnlinkedWikibase.', 2)
    end
    return api
end

local function copy(value)
    if type(value) ~= 'table' then return value end
    local result = {}
    for key, item in pairs(value) do result[key] = copy(item) end
    return result
end

function p.isValidEntityId(id)
    return type(id) == 'string' and (
        id:match('^[QPL][1-9]%d*$') ~= nil or
        id:match('^L[1-9]%d*%-[FS][1-9]%d*$') ~= nil)
end

function p.getEntityIdForCurrentPage()
    local id = php.registeredEntityId()
    if not id then
        local api = backend()
        if type(api.getEntityIdForCurrentPage) ~= 'function' then
            error('This version of UnlinkedWikibase cannot resolve the current page. Pass an explicit entity ID.', 2)
        end
        id = api.getEntityIdForCurrentPage()
    end
    if id == nil or id == '' or id == false then return nil end
    if not p.isValidEntityId(id) then
        error('The page association does not contain a valid Wikidata entity ID.', 2)
    end
    return id
end

function p.getEntity(id)
    if id == nil or id == '' then id = p.getEntityIdForCurrentPage() end
    if id == nil then return nil end
    if not p.isValidEntityId(id) then error('Invalid Wikidata entity ID: ' .. tostring(id), 2) end
    if cache[id] ~= nil then return cache[id] ~= false and copy(cache[id]) or nil end
    local api = backend()
    local getEntity = api.getEntityObject or api.getEntity
    local entity = getEntity(id)
    if type(entity) == 'table' and entity.error then
        error('Wikidata lookup failed for ' .. id .. ': ' .. tostring(entity.error), 2)
    end
    if type(entity) == 'table' and type(entity.result) == 'table' then
        entity = entity.result
    end
    if type(entity) == 'table' and entity.missing ~= nil then
        cache[id] = false
        return nil
    end
    -- Wikidata may return the canonical ID of a redirected entity.
    if type(entity) ~= 'table' or not p.isValidEntityId(entity.id) or entity.id:sub(1, 1) ~= id:sub(1, 1) then
        error('No confirmed Wikidata data for ' .. id .. '. The background fetch may still be pending.', 2)
    end
    cache[id] = copy(entity)
    cache[entity.id] = cache[id]
    return copy(entity)
end

function p.entityExists(id)
    return p.getEntity(id) ~= nil
end

function p.resolvePropertyId(property)
    if type(property) == 'string' and property:match('^P[1-9]%d*$') then return property end
    error('Pass an explicit Wikidata property ID (P-ID).', 2)
end

local function term(id, field, language)
    local entity = p.getEntity(id)
    local entry = entity and entity[field] and entity[field][language]
    return type(entry) == 'table' and entry.value or nil
end

function p.getLabelByLang(id, language) return term(id, 'labels', language) end
function p.getDescriptionByLang(id, language) return term(id, 'descriptions', language) end

function p.getLabel(id)
    return p.getLabelByLang(id, mw.language.getContentLanguage().code)
end
p.label = p.getLabel

function p.getDescription(id)
    return p.getDescriptionByLang(id, mw.language.getContentLanguage().code)
end

function p.getSitelink(id, site)
    local entity = p.getEntity(id)
    if not entity then return nil end
    if site then
        local link = entity.sitelinks and entity.sitelinks[site]
        return link and link.title or nil
    end
    -- An omitted site refers to the local page association.
    local api = backend()
    if type(api.getLocalTitle) ~= 'function' then
        error('UnlinkedWikibase does not provide a local title lookup.', 2)
    end
    local title = api.getLocalTitle(entity.id)
    return title and title.prefixedText or nil
end
p.sitelink = p.getSitelink

function p.renderSnak(snak)
    if type(snak) ~= 'table' then error('Invalid Wikidata snak.', 2) end
    if snak.snaktype == 'novalue' then return 'kein Wert' end
    if snak.snaktype == 'somevalue' then return 'unbekannter Wert' end
    error('Unsupported Wikidata value type: '
        .. tostring(snak.datavalue and snak.datavalue.type or snak.snaktype), 2)
end

return p
